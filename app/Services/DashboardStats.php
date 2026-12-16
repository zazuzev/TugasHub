<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Enums\Role;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\Submission;
use App\Models\User;

/** Semua angka dashboard dihitung dari database dan dibatasi pada pengguna yang login. */
class DashboardStats
{
    public function student(User $user): array
    {
        $courseIds = $user->enrolledCourses()->where('courses.is_active', true)->pluck('courses.id');

        $assignmentIds = Assignment::query()
            ->whereIn('course_id', $courseIds)
            ->where('status', AssignmentStatus::Published->value)
            ->pluck('id');

        $mine = Submission::query()
            ->where('student_id', $user->id)
            ->whereIn('assignment_id', $assignmentIds);

        $submitted = (clone $mine)->count();

        return [
            'courses' => $courseIds->count(),
            'pending' => max($assignmentIds->count() - $submitted, 0),
            'submitted' => $submitted,
            'graded' => (clone $mine)->whereNotNull('grade_published_at')->count(),
        ];
    }

    public function lecturer(User $user): array
    {
        $courseIds = $user->taughtCourses()->where('is_active', true)->pluck('id');
        $assignments = Assignment::query()->whereIn('course_id', $courseIds);
        $submissions = Submission::query()->whereIn('assignment_id', (clone $assignments)->select('id'));

        return [
            'courses' => $courseIds->count(),
            'active_assignments' => (clone $assignments)->where('status', AssignmentStatus::Published->value)->count(),
            'submissions' => (clone $submissions)->count(),
            'ungraded' => (clone $submissions)->whereNull('score')->count(),
        ];
    }

    public function admin(): array
    {
        return [
            'students' => User::where('role', Role::Student->value)->count(),
            'lecturers' => User::where('role', Role::Lecturer->value)->count(),
            'inactive' => User::where('is_active', false)->count(),
            'faculties' => Faculty::count(),
            'study_programs' => StudyProgram::count(),
            'courses' => Course::count(),
        ];
    }
}
