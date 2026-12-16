<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        return view('lecturer.courses.index', [
            'courses' => $request->user()->taughtCourses()
                ->withCount(['students', 'assignments'])->orderBy('course_name')->get(),
        ]);
    }

    public function show(Course $course): View
    {
        Gate::authorize('view', $course);

        return view('lecturer.courses.show', [
            'course' => $course,
            'students' => $course->students()->with('studyProgram')->orderBy('name')->paginate(25),
            'assignments' => $course->assignments()->orderByDesc('deadline')->get(),
        ]);
    }
}
