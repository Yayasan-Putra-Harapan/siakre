<?php

namespace App\Enums;

enum Jenjang: string
{
    case Tpa = 'tpa';
    case Paud = 'paud';
    case Tk = 'tk';
    case Sd = 'sd';
    case Smp = 'smp';
    case Sma = 'sma';

    public function label(): string
    {
        return match ($this) {
            self::Tpa => 'TPA',
            self::Paud => 'PAUD',
            self::Tk => 'TK',
            self::Sd => 'SD',
            self::Smp => 'SMP',
            self::Sma => 'SMA',
        };
    }

    public function fullName(): string
    {
        return match ($this) {
            self::Tpa => 'Taman Penitipan Anak (TPA)',
            self::Paud => 'Pendidikan Anak Usia Dini (PAUD)',
            self::Tk => 'Taman Kanak-Kanak (TK)',
            self::Sd => 'Sekolah Dasar (SD)',
            self::Smp => 'Sekolah Menengah Pertama (SMP)',
            self::Sma => 'Sekolah Menengah Atas (SMA)',
        };
    }

    /**
     * Map school jenjang to its official BAN-PDM regulation scope (PAUD or DASMEN).
     */
    public function regulationScope(): RegulationScope
    {
        return match ($this) {
            self::Tpa, self::Paud, self::Tk => RegulationScope::Paud,
            self::Sd, self::Smp, self::Sma => RegulationScope::Dasmen,
        };
    }

    /**
     * Get badge Tailwind CSS classes for display in UI.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Tpa => 'bg-teal-100 text-teal-800 border-teal-200',
            self::Paud => 'bg-sky-100 text-sky-800 border-sky-200',
            self::Tk => 'bg-cyan-100 text-cyan-800 border-cyan-200',
            self::Sd => 'bg-rose-100 text-rose-800 border-rose-200',
            self::Smp => 'bg-indigo-100 text-indigo-800 border-indigo-200',
            self::Sma => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    }

    /**
     * Get the asset URL of the school's official Putra Harapan logo.
     */
    public function logoPath(): string
    {
        return match ($this) {
            self::Sd => asset('images/logo-sd-putra-harapan.jpg'),
            default => asset('images/logo-putra-harapan.png'),
        };
    }

    /**
     * Get theme color palette config matching each school unit logo for operator branding.
     *
     * @return array<string, string>
     */
    public function themeColors(): array
    {
        return match ($this) {
            self::Tpa => [
                'primary' => '#0D9488',
                'mid' => '#0F766E',
                'dark' => '#115E59',
                'deep' => '#134E4A',
                'ink' => '#042F2E',
                'light' => '#F0FDFA',
                'tint_100' => '#CCFBF1',
                'tint_200' => '#99F6E4',
                'tint_300' => '#5EEAD4',
                'tint_400' => '#2DD4BF',
                'soft_border' => '#99F6E4',
                'bg_tint' => '#F4FBFB',
                'brand_red' => '#0D9488',
            ],
            self::Paud => [
                'primary' => '#009FE3',
                'mid' => '#0B4274',
                'dark' => '#062E51',
                'deep' => '#062E51',
                'ink' => '#041E36',
                'light' => '#F0F9FF',
                'tint_100' => '#E0F2FE',
                'tint_200' => '#BAE6FD',
                'tint_300' => '#7DD3FC',
                'tint_400' => '#38BDF8',
                'soft_border' => '#BAE6FD',
                'bg_tint' => '#F3F8FC',
                'brand_red' => '#009FE3',
            ],
            self::Tk => [
                'primary' => '#0891B2',
                'mid' => '#0E7490',
                'dark' => '#155E75',
                'deep' => '#164E63',
                'ink' => '#083344',
                'light' => '#ECFEFF',
                'tint_100' => '#CFFAFE',
                'tint_200' => '#A5F3FC',
                'tint_300' => '#67E8F9',
                'tint_400' => '#22D3EE',
                'soft_border' => '#A5F3FC',
                'bg_tint' => '#F2FCFD',
                'brand_red' => '#0891B2',
            ],
            self::Sd => [
                'primary' => '#FF2626',      // Thunderbird 500
                'mid' => '#FC0606',          // Thunderbird 600
                'dark' => '#DB0000',         // Thunderbird 700
                'deep' => '#900C0C',         // Thunderbird 900
                'ink' => '#500000',          // Thunderbird 950
                'light' => '#FFF0F0',        // Thunderbird 50
                'tint_100' => '#FFDDDD',     // Thunderbird 100
                'tint_200' => '#FFC1C1',     // Thunderbird 200
                'tint_300' => '#FF9595',     // Thunderbird 300
                'tint_400' => '#FF5959',     // Thunderbird 400
                'soft_border' => '#FFC1C1',  // Thunderbird 200
                'bg_tint' => '#FFF0F0',      // Thunderbird 50
                'brand_red' => '#DC2626',
            ],
            self::Smp => [
                'primary' => '#1D4ED8',
                'mid' => '#1E40AF',
                'dark' => '#1E3A8A',
                'deep' => '#172554',
                'ink' => '#0F172A',
                'light' => '#EFF6FF',
                'tint_100' => '#DBEAFE',
                'tint_200' => '#BFDBFE',
                'tint_300' => '#93C5FD',
                'tint_400' => '#60A5FA',
                'soft_border' => '#BFDBFE',
                'bg_tint' => '#F4F8FF',
                'brand_red' => '#1D4ED8',
            ],
            self::Sma => [
                'primary' => '#334155',
                'mid' => '#1E293B',
                'dark' => '#0F172A',
                'deep' => '#0F172A',
                'ink' => '#020617',
                'light' => '#F8FAFC',
                'tint_100' => '#F1F5F9',
                'tint_200' => '#CBD5E1',
                'tint_300' => '#94A3B8',
                'tint_400' => '#64748B',
                'soft_border' => '#CBD5E1',
                'bg_tint' => '#F8FAFC',
                'brand_red' => '#334155',
            ],
        };
    }
}
