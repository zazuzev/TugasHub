<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        return view('student.courses.index', [
            'courses' => $request->user()->enrolledCourses()->with('lecturer')->orderBy('courses.course_name')->get(),
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        Gate::authorize('view', $course);

        return view('student.courses.show', [
            'course' => $course->load('lecturer'),
            'assignments' => Assignment::visibleToStudent($request->user())
                ->where('course_id', $course->id)->orderBy('deadline')->get(),
        ]);
    }
}
