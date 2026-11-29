<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Menunggu = 'menunggu';
    case Valid = 'valid';
    case Revisi = 'revisi';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Pantauan',
            self::Valid => 'Sesuai / Terverifikasi',
            self::Revisi => 'Perlu Perbaikan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Menunggu => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Valid => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Revisi => 'bg-rose-100 text-rose-800 border-rose-200',
        };
    }
}
