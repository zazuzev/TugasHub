<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;

/** Daftar dashboard dari data nyata, dibatasi pada pengguna yang login. Semua relasi di-eager-load. */
class DashboardLists
{
    private const LIMIT = 5;

    public function student(User $user): array
    {
        $pending = Assignment::visibleToStudent($user)
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $user->id))
            ->with('course');

        return [
            'deadlines' => (clone $pending)->where('deadline', '>', now())->orderBy('deadline')->limit(self::LIMIT)->get(),
            'overdue' => (clone $pending)->where('deadline', '<=', now())->orderByDesc('deadline')->limit(self::LIMIT)->get(),
            'recent' => $user->submissions()->with('assignment.course')->orderByDesc('submitted_at')->limit(self::LIMIT)->get(),
        ];
    }

    public function lecturer(User $user): array
    {
        $courseIds = $user->taughtCourses()->select('id');
        $assignmentIds = Assignment::query()->whereIn('course_id', $courseIds)->select('id');

        return [
            'recentAssignments' => Assignment::query()->whereIn('course_id', $courseIds)
                ->with(['course' => fn ($q) => $q->withCount('students')])
                ->withCount('submissions')
                ->orderByDesc('id')->limit(self::LIMIT)->get(),
            'recentSubmissions' => Submission::query()->whereIn('assignment_id', $assignmentIds)
                ->with(['assignment', 'student'])
                ->orderByDesc('submitted_at')->limit(self::LIMIT)->get(),
        ];
    }
}
