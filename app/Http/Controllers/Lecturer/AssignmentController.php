<?php

namespace App\Http\Controllers\Lecturer;

use App\Enums\AssignmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\AssignmentRequest;
use App\Models\Assignment;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(private ActivityLogger $log, private NotificationService $notifications) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = AssignmentStatus::tryFrom((string) $request->input('status'));

        $assignments = Assignment::query()
            ->whereIn('course_id', $user->taughtCourses()->select('id'))
            ->when($request->filled('course'), fn ($q) => $q->where('course_id', (int) $request->input('course')))
            ->when($status, fn ($q, AssignmentStatus $s) => $q->where('status', $s->value))
            ->with('course')->withCount('submissions')
            ->orderByDesc('deadline')->paginate(15)->withQueryString();

        return view('lecturer.assignments.index', [
            'assignments' => $assignments,
            'courses' => $this->courseOptions($request, false),
        ]);
    }

    public function create(Request $request): View
    {
        return view('lecturer.assignments.form', [
            'assignment' => new Assignment,
            'courses' => $this->courseOptions($request, true),
            'selectedCourse' => $request->input('course'),
        ]);
    }

    public function store(AssignmentRequest $request): RedirectResponse
    {
        $user = $request->user();
        $course = $user->taughtCourses()->where('is_active', true)->findOrFail($request->validated('course_id'));

        $assignment = new Assignment($this->fields($request));
        $assignment->course_id = $course->id;        // diturunkan di server, bukan dari input
        $assignment->lecturer_id = $user->id;
        $assignment->status = $request->validated('action') === 'publish'
            ? AssignmentStatus::Published : AssignmentStatus::Draft;
        $assignment->save();

        $this->log->record($user, 'assignment.created', $assignment, ['status' => $assignment->status->value]);
        if ($assignment->status === AssignmentStatus::Published) {
            $this->notifications->assignmentPublished($assignment);
        }

        return redirect()->route('lecturer.assignments.index')
            ->with('success', $assignment->status === AssignmentStatus::Published ? 'Tugas dibuat dan diterbitkan.' : 'Tugas disimpan sebagai draf.');
    }

    public function edit(Assignment $assignment): View
    {
        Gate::authorize('manage', $assignment);

        return view('lecturer.assignments.form', [
            'assignment' => $assignment->load('course'),
            'courses' => [],
            'selectedCourse' => null,
        ]);
    }

    public function update(AssignmentRequest $request, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('manage', $assignment);

        $oldDeadline = $assignment->deadline;
        $assignment->fill($this->fields($request));
        $deadlineChanged = $assignment->isDirty('deadline');
        $assignment->save();

        $this->log->record($request->user(), 'assignment.updated', $assignment, ['fields' => $this->log->changedFields($assignment)]);

        // Perubahan deadline pada tugas yang sudah terlihat mahasiswa dicatat dan ditampilkan kepada mereka.
        if ($deadlineChanged && $assignment->status !== AssignmentStatus::Draft) {
            $this->log->record($request->user(), 'assignment.deadline_changed', $assignment, [
                'from' => $oldDeadline->toIso8601String(),
                'to' => $assignment->deadline->toIso8601String(),
            ]);
        }

        return redirect()->route('lecturer.assignments.index')->with('success', 'Tugas berhasil diperbarui.');
    }

    public function publish(Request $request, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('manage', $assignment);

        if ($assignment->status === AssignmentStatus::Published) {
            return back()->with('error', 'Tugas sudah diterbitkan.');
        }
        if (! $assignment->course->is_active) {
            return back()->with('error', 'Mata kuliah diarsipkan, tugas tidak dapat diterbitkan.');
        }
        if ($assignment->deadline->lte(now())) {
            return back()->with('error', 'Deadline sudah lewat. Ubah deadline sebelum menerbitkan tugas.');
        }

        $assignment->status = AssignmentStatus::Published;
        $assignment->save();
        $this->log->record($request->user(), 'assignment.published', $assignment);
        $this->notifications->assignmentPublished($assignment);

        return back()->with('success', 'Tugas diterbitkan dan terlihat oleh mahasiswa.');
    }

    /** Tugas tidak dihapus; diarsipkan agar riwayat pengumpulan dan nilai tetap utuh. */
    public function archive(Request $request, Assignment $assignment): RedirectResponse
    {
        Gate::authorize('manage', $assignment);

        if ($assignment->status === AssignmentStatus::Archived) {
            return back()->with('error', 'Tugas sudah diarsipkan.');
        }

        $assignment->status = AssignmentStatus::Archived;
        $assignment->save();
        $this->log->record($request->user(), 'assignment.archived', $assignment);

        return back()->with('success', 'Tugas diarsipkan dan disembunyikan dari mahasiswa.');
    }

    private function fields(AssignmentRequest $request): array
    {
        $data = $request->validated();

        return [
            'title' => $data['title'],
            'description' => $data['description'],
            'available_at' => $data['available_at'] ?? null,
            'deadline' => $data['deadline'],
            'max_file_size_kb' => (int) $data['max_file_size_mb'] * 1024,
            'allowed_extensions' => array_values(array_unique($data['allowed_extensions'])),
            'allow_resubmission' => $data['allow_resubmission'],
        ];
    }

    private function courseOptions(Request $request, bool $activeOnly): array
    {
        return $request->user()->taughtCourses()
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->orderBy('course_name')->get()
            ->mapWithKeys(fn ($c) => [$c->id => $c->course_code.' · '.$c->course_name])->all();
    }
}
