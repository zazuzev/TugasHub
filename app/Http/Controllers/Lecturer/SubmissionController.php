<?php

namespace App\Http\Controllers\Lecturer;

use App\Exceptions\SubmissionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\GradeSubmissionRequest;
use App\Models\ActivityLog;
use App\Models\Assignment;
use App\Models\Submission;
use App\Services\GradingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    private const FILTERS = ['missing', 'ontime', 'late', 'ungraded', 'graded', 'published'];

    public function __construct(private GradingService $grading) {}

    /** Rekap per tugas: semua peserta mata kuliah beserta status pengumpulan dan penilaian. */
    public function index(Request $request, Assignment $assignment): View
    {
        Gate::authorize('manage', $assignment);

        $filter = in_array($request->input('status'), self::FILTERS, true) ? $request->input('status') : null;
        $mine = fn ($q) => $q->where('assignment_id', $assignment->id);

        $students = $assignment->course->students()
            ->with(['submissions' => $mine])
            ->when($filter === 'missing', fn ($q) => $q->whereDoesntHave('submissions', $mine))
            ->when($filter && $filter !== 'missing', fn ($q) => $q->whereHas('submissions', function ($s) use ($assignment, $filter) {
                $s->where('assignment_id', $assignment->id);
                match ($filter) {
                    'ontime' => $s->where('is_late', false),
                    'late' => $s->where('is_late', true),
                    'ungraded' => $s->whereNull('score'),
                    'graded' => $s->whereNotNull('score'),
                    'published' => $s->whereNotNull('grade_published_at'),
                };
            }))
            ->orderBy('name')->paginate(25)->withQueryString();

        $all = Submission::where('assignment_id', $assignment->id);
        $total = $assignment->course->students()->count();
        $submitted = (clone $all)->count();

        return view('lecturer.submissions.index', [
            'assignment' => $assignment->load('course'),
            'students' => $students,
            'filter' => $filter,
            'summary' => [
                'students' => $total,
                'submitted' => $submitted,
                'missing' => max($total - $submitted, 0),
                'late' => (clone $all)->where('is_late', true)->count(),
                'ungraded' => (clone $all)->whereNull('score')->count(),
                'published' => (clone $all)->whereNotNull('grade_published_at')->count(),
            ],
        ]);
    }

    public function edit(Submission $submission): View
    {
        Gate::authorize('grade', $submission);
        $submission->load('assignment.course', 'student', 'grader');

        return view('lecturer.submissions.grade', [
            'submission' => $submission,
            'history' => ActivityLog::with('user')
                ->where('subject_type', Submission::class)->where('subject_id', $submission->id)
                ->where('action', 'submission.graded')->latest('id')->get(),
        ]);
    }

    public function update(GradeSubmissionRequest $request, Submission $submission): RedirectResponse
    {
        $result = $this->grading->save(
            $request->user(), $submission, (float) $request->validated('score'),
            $request->validated('feedback'), $request->validated('action') === 'publish',
        );

        return back()->with('success', $this->message($result));
    }

    public function publish(Request $request, Submission $submission): RedirectResponse
    {
        Gate::authorize('grade', $submission);

        if ($submission->grade_published_at) {
            return back()->with('error', 'Nilai sudah diterbitkan.');
        }

        try {
            $result = $this->grading->publish($request->user(), $submission);
        } catch (SubmissionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $this->message($result));
    }

    private function message(array $result): string
    {
        return match (true) {
            ! $result['changed'] => 'Tidak ada perubahan untuk disimpan.',
            $result['first_publish'] => 'Nilai disimpan dan diterbitkan. Mahasiswa menerima notifikasi.',
            $result['was_published'] => 'Perubahan disimpan. Mahasiswa menerima notifikasi pembaruan.',
            default => 'Nilai disimpan sebagai draf. Belum terlihat oleh mahasiswa.',
        };
    }
}
