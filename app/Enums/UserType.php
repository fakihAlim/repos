<?php

namespace App\Enums;

enum UserType: string
{
    case Mahasiswa = 'mahasiswa';
    case Dosen = 'dosen';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Mahasiswa => 'Mahasiswa',
            self::Dosen => 'Dosen',
            self::Staff => 'Staf Perpustakaan',
        };
    }
}
