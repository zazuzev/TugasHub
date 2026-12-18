<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    /** Mahasiswa pemilik, atau dosen pengampu mata kuliah tugas tersebut. Admin tidak termasuk. */
    public function view(User $user, Submission $submission): bool
    {
        if ($user->hasRole(Role::Student)) {
            return $submission->student_id === $user->id;
        }

        return $this->isCourseLecturer($user, $submission);
    }

    public function download(User $user, Submission $submission): bool
    {
        return $this->view($user, $submission);
    }

    /** Menilai, memberi feedback, dan menerbitkan: hanya dosen pengampu saat ini. */
    public function grade(User $user, Submission $submission): bool
    {
        return $this->isCourseLecturer($user, $submission);
    }

    private function isCourseLecturer(User $user, Submission $submission): bool
    {
        return $user->hasRole(Role::Lecturer) && $submission->assignment->course->lecturer_id === $user->id;
    }
}
