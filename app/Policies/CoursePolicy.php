<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    /** Dosen pengampu atau mahasiswa terdaftar. Admin tidak otomatis dianggap dosen/mahasiswa. */
    public function view(User $user, Course $course): bool
    {
        if ($user->hasRole(Role::Lecturer)) {
            return $course->lecturer_id === $user->id;
        }

        if ($user->hasRole(Role::Student)) {
            return $course->students()->whereKey($user->id)->exists();
        }

        return false;
    }

    /** Mengelola tugas dan penilaian: hanya dosen pengampu. */
    public function manage(User $user, Course $course): bool
    {
        return $user->hasRole(Role::Lecturer) && $course->lecturer_id === $user->id;
    }
}
