<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    /** Dosen pengampu (semua status) atau mahasiswa yang berhak (lihat Assignment::scopeVisibleToStudent). */
    public function view(User $user, Assignment $assignment): bool
    {
        if ($user->hasRole(Role::Lecturer)) {
            return $assignment->course->lecturer_id === $user->id;
        }

        if ($user->hasRole(Role::Student)) {
            return Assignment::visibleToStudent($user)->whereKey($assignment->id)->exists();
        }

        return false;
    }

    /** Ubah, terbitkan, arsipkan: hanya dosen pengampu mata kuliah (bukan pembuat historis). */
    public function manage(User $user, Assignment $assignment): bool
    {
        return $user->hasRole(Role::Lecturer) && $assignment->course->lecturer_id === $user->id;
    }
}
