<?php

namespace App\Enums;

enum RegulationStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft (Menunggu Review)',
            self::Active => 'Disahkan & Aktif',
            self::Archived => 'Riwayat Aturan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Active => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            self::Archived => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }
}

