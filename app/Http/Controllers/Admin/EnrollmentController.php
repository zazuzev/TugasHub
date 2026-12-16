<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EnrollStudentsRequest;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    private const CANDIDATE_LIMIT = 50;

    public function __construct(private ActivityLogger $log) {}

    public function index(): View
    {
        return view('admin.enrollments.index', [
            'courses' => Course::with('lecturer')->withCount('students')->orderBy('course_name')->paginate(15),
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        $search = addcslashes(trim((string) $request->input('q')), '%_\\');

        $candidates = User::where('role', 'student')->where('is_active', true)
            ->whereNotIn('id', $course->students()->select('users.id'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('student_number', 'like', "%{$search}%")))
            ->orderBy('name')->limit(self::CANDIDATE_LIMIT)->get();

        return view('admin.enrollments.show', [
            'course' => $course->load('lecturer'),
            'members' => $course->students()->with('studyProgram')->orderBy('name')->paginate(25),
            'candidates' => $candidates,
            'candidateLimit' => self::CANDIDATE_LIMIT,
        ]);
    }

    public function store(EnrollStudentsRequest $request, Course $course): RedirectResponse
    {
        if (! $course->is_active) {
            return back()->with('error', 'Mata kuliah diarsipkan. Aktifkan kembali sebelum menambah peserta.');
        }

        $pivot = collect($request->validated('student_ids'))->unique()
            ->mapWithKeys(fn ($id) => [(int) $id => ['joined_at' => now()]])->all();

        // syncWithoutDetaching + unique constraint: tidak ada pendaftaran ganda.
        $attached = $course->students()->syncWithoutDetaching($pivot)['attached'];

        if ($attached) {
            $this->log->record($request->user(), 'enrollment.added', $course, ['student_ids' => $attached]);
        }

        return back()->with('success', count($attached).' mahasiswa ditambahkan.');
    }

    public function destroy(Request $request, Course $course, User $student): RedirectResponse
    {
        abort_unless($course->students()->whereKey($student->id)->exists(), 404);

        // Riwayat akademik dipertahankan: peserta yang sudah punya pengumpulan tidak boleh dikeluarkan.
        $hasHistory = Submission::where('student_id', $student->id)
            ->whereIn('assignment_id', $course->assignments()->select('id'))
            ->exists();

        if ($hasHistory) {
            return back()->with('error', 'Mahasiswa sudah memiliki pengumpulan tugas di mata kuliah ini dan tidak dapat dikeluarkan.');
        }

        $course->students()->detach($student->id);
        $this->log->record($request->user(), 'enrollment.removed', $course, ['student_id' => $student->id]);

        return back()->with('success', 'Mahasiswa dikeluarkan dari mata kuliah.');
    }
}
