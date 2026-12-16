<?php

namespace App\Enums;

enum Role: string
{
    case Student = 'student';
    case Lecturer = 'lecturer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Mahasiswa',
            self::Lecturer => 'Dosen',
            self::Admin => 'Admin',
        };
    }

    public function dashboardRoute(): string
    {
        return $this->value.'.dashboard';
    }
}
