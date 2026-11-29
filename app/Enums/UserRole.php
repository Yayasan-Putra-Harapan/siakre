<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Operator = 'operator';
    case YayasanStaff = 'yayasan_staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator Yayasan',
            self::Operator => 'Operator Sekolah (SISPENA)',
            self::YayasanStaff => 'Staf / Guru Yayasan (Non-SISPENA)',
        };
    }
}
