<?php

namespace App\Enums;

enum RegulationScope: string
{
    case Paud = 'paud';
    case Dasmen = 'dasmen';

    public function label(): string
    {
        return match ($this) {
            self::Paud => 'PAUD',
            self::Dasmen => 'DASMEN',
        };
    }

    public function fullDescription(): string
    {
        return match ($this) {
            self::Paud => 'PAUD (TPA, PAUD, TK)',
            self::Dasmen => 'DASMEN (SD, SMP, SMA)',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Paud => 'bg-sky-100 text-sky-800 border-sky-200',
            self::Dasmen => 'bg-indigo-100 text-indigo-800 border-indigo-200',
        };
    }
}

