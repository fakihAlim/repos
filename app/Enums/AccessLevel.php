<?php

namespace App\Enums;

enum AccessLevel: string
{
    case Public = 'public';
    case Authenticated = 'authenticated';
    case StaffOnly = 'staff_only';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Publik',
            self::Authenticated => 'Login Kampus',
            self::StaffOnly => 'Khusus Petugas',
        };
    }
}
