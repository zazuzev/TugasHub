<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseRequest;
use App\Models\Course;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    private const FIELDS = ['course_code', 'course_name', 'lecturer_id', 'semester', 'academic_year', 'description'];

    public function __construct(private ActivityLogger $log) {}

    public function index(Request $request): View
    {
        $search = addcslashes(trim((string) $request->input('q')), '%_\\');
        $status = $request->input('status');

        $courses = Course::query()->with('lecturer')->withCount('students')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('course_code', 'like', "%{$search}%")
                ->orWhere('course_name', 'like', "%{$search}%")))
            ->when(in_array($status, ['active', 'archived'], true), fn ($q) => $q->where('is_active', $status === 'active'))
            ->orderBy('course_name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.courses.index', ['courses' => $courses]);
    }

    public function create(): View
    {
        return $this->form(new Course);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $course = new Course($request->safe()->only(self::FIELDS));
        $course->is_active = true;
        $course->save();

        $this->log->record($request->user(), 'course.created', $course);

        return redirect()->route('admin.courses.index')->with('success', 'Mata kuliah berhasil ditambahkan.');
    }

    public function edit(Course $course): View
    {
        return $this->form($course);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $course->update($request->safe()->only(self::FIELDS));
        $this->log->record($request->user(), 'course.updated', $course, ['fields' => $this->log->changedFields($course)]);

        return redirect()->route('admin.courses.index')->with('success', 'Mata kuliah berhasil diperbarui.');
    }

    /** Mata kuliah tidak dihapus; diarsipkan agar tugas dan nilai tetap tersimpan. */
    public function toggleStatus(Request $request, Course $course): RedirectResponse
    {
        $course->is_active = ! $course->is_active;
        $course->save();

        $this->log->record($request->user(), $course->is_active ? 'course.restored' : 'course.archived', $course);

        return back()->with('success', $course->is_active ? 'Mata kuliah diaktifkan kembali.' : 'Mata kuliah diarsipkan.');
    }

    private function form(Course $course): View
    {
        $lecturers = User::where('role', 'lecturer')
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $course->lecturer_id))
            ->orderBy('name')->get()
            ->mapWithKeys(fn (User $u) => [$u->id => trim("{$u->name} ({$u->lecturer_number})")])
            ->all();

        return view('admin.courses.form', [
            'course' => $course,
            'lecturers' => $lecturers,
            'semesters' => array_combine(CourseRequest::SEMESTERS, CourseRequest::SEMESTERS),
        ]);
    }
}
