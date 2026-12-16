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

    /**
     * Canonical school unit display name matching SIAKRE & thesis naming without altering MDM database values.
     */
    public function displayUnitName(): string
    {
        return match ($this) {
            self::Tpa => 'TPA Putra Harapan',
            self::Paud => 'PAUD Putra Harapan',
            self::Tk => 'TK Putra Harapan',
            self::Sd => 'SD Putra Harapan',
            self::Smp => 'SMP Putra Harapan',
            self::Sma => 'SMA Putra Harapan',
        };
    }

    /**
     * Resolve SIAKRE Jenjang enum from Master Data Yayasan unit jenjang/code strings.
     * Note: BOARDING is intentionally excluded because BAN-PDM accreditation is scoped to SMP and SMA.
     */
    public static function fromMasterJenjang(?string $masterJenjang): ?self
    {
        $normalized = strtoupper(trim((string) $masterJenjang));

        return match ($normalized) {
            'TPA' => self::Tpa,
            'PG', 'PAUD', 'KB' => self::Paud,
            'TK' => self::Tk,
            'SD' => self::Sd,
            'SMP' => self::Smp,
            'SMA' => self::Sma,
            default => null,
        };
    }

    /**
     * Canonical code used by Yayasan Master Data for this accreditation unit.
     */
    public function masterJenjangCode(): string
    {
        return match ($this) {
            self::Tpa => 'TPA',
            self::Paud => 'PG',
            self::Tk => 'TK',
            self::Sd => 'SD',
            self::Smp => 'SMP',
            self::Sma => 'SMA',
        };
    }

    /**
     * Canonical educational progression order from TPA through SMA.
     */
    public function sortOrder(): int
    {
        return match ($this) {
            self::Tpa => 1,
            self::Paud => 2,
            self::Tk => 3,
            self::Sd => 4,
            self::Smp => 5,
            self::Sma => 6,
        };
    }

    /**
     * Resolve sort weight from a SIAKRE or Master Data jenjang/unit code string.
     */
    public static function sortWeightFromValue(?string $value): int
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return 99;
        }

        $mapped = self::tryFrom(strtolower($raw))
            ?? self::fromMasterJenjang($raw);

        if ($mapped !== null) {
            return $mapped->sortOrder();
        }

        if (strtoupper($raw) === 'BOARDING') {
            return 7;
        }

        return 99;
    }

    /**
     * Portable SQL CASE expression for ordering rows chronologically by jenjang (TPA -> SMA).
     */
    public static function orderSqlCase(string $column = 'jenjang'): string
    {
        return "CASE {$column} "
            ."WHEN 'tpa' THEN 1 "
            ."WHEN 'paud' THEN 2 "
            ."WHEN 'tk' THEN 3 "
            ."WHEN 'sd' THEN 4 "
            ."WHEN 'smp' THEN 5 "
            ."WHEN 'sma' THEN 6 "
            .'ELSE 99 END';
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
            self::Tpa, self::Paud, self::Tk => 'bg-[#FDF2F8] text-[#8E094E] border-[#F9A8D4]',
            self::Sd => 'bg-rose-100 text-rose-800 border-rose-200',
            self::Smp => 'bg-sky-100 text-sky-700 border-sky-300',
            self::Sma => 'bg-[#E8EFF3] text-[#16314A] border-[#A9BDC9]',
        };
    }

    /**
     * Get the asset URL of the school's official Putra Harapan logo.
     */
    public function logoPath(): string
    {
        return match ($this) {
            self::Tpa, self::Paud, self::Tk => asset('images/logo-paud-putra-harapan.png'),
            self::Sd => asset('images/logo-sd-putra-harapan.jpg'),
            self::Smp => asset('images/logo-smp-putra-harapan.jpg'),
            self::Sma => asset('images/logo-sma-putra-harapan.jpg'),
        };
    }

    /**
     * Get theme color palette config matching each school unit logo for operator branding.
     *
     * @return array{
     *     primary: string,
     *     mid: string,
     *     dark: string,
     *     deep: string,
     *     ink: string,
     *     light: string,
     *     tint_100: string,
     *     tint_200: string,
     *     tint_300: string,
     *     tint_400: string,
     *     soft_border: string,
     *     bg_tint: string,
     *     hero_gradient: string,
     *     hover_shadow: string,
     *     ring_shadow: string,
     *     brand_red: string,
     *     scale_colors: array<int, string>
     * }
     */
    public function themeColors(): array
    {
        return match ($this) {
            self::Tpa, self::Paud, self::Tk => [
                'primary' => '#D81078',      // Official PAUD Terpadu Logo Magenta-Fuchsia
                'mid' => '#B80D65',          // Rich Berry Magenta
                'dark' => '#8E094E',         // Deep Mulberry Pink
                'deep' => '#73063E',         // Deep Plum Magenta
                'ink' => '#4A0327',          // Darkest Berry Ink
                'light' => '#FDF2F8',        // Soft Rose Blush Tint
                'tint_100' => '#FCE7F3',     // Pink Blush 100
                'tint_200' => '#FBCFE8',     // Soft Blossom Pink 200
                'tint_300' => '#F472B6',     // Bright Rose Pink
                'tint_400' => '#EC4899',     // Vibrant Pink Accent
                'soft_border' => '#F9A8D4',  // Crisp Pink Soft Border
                'bg_tint' => '#FDF2F8',      // Clean Blush Surface
                'hero_gradient' => 'linear-gradient(135deg, #EC4899 0%, #D81078 50%, #8E094E 100%)',
                'hover_shadow' => 'rgba(216, 16, 120, 0.14)',
                'ring_shadow' => 'rgba(236, 72, 153, 0.28)',
                'brand_red' => '#D81078',
                'scale_colors' => [1 => '#73063E', 2 => '#8E094E', 3 => '#B80D65', 4 => '#D81078'],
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
                'hero_gradient' => 'linear-gradient(135deg, #FF5959 0%, #FF2626 48%, #DB0000 100%)',
                'hover_shadow' => 'rgba(255, 38, 38, 0.08)',
                'ring_shadow' => 'rgba(255, 193, 193, 0.45)',
                'brand_red' => '#DC2626',
                'scale_colors' => [1 => '#AF0505', 2 => '#DB0000', 3 => '#FC0606', 4 => '#FF2626'],
            ],
            self::Smp => [
                'primary' => '#0EA5E9',      // Luminous Light Sky Blue matching SMP Boarding School emblem
                'mid' => '#0284C7',          // Vivid Cerulean Sky (clearly distinct from Admin Cobalt/Navy)
                'dark' => '#0369A1',         // Bright Ocean Sky
                'deep' => '#075985',         // Crisp Cerulean Ink
                'ink' => '#0C4A6E',          // Sky 900
                'light' => '#E0F6FF',        // Glowing Light Blue Ice Tint
                'tint_100' => '#BAE6FD',     // Sky 200 Highlight
                'tint_200' => '#7DD3FC',     // Electric Sky 300 Border
                'tint_300' => '#38BDF8',     // Vibrant Light Blue 400
                'tint_400' => '#38BDF8',     // Luminous Light Blue Accent
                'soft_border' => '#7DD3FC',  // Glowing Light Blue Border
                'bg_tint' => '#F0FAFF',      // Fresh Luminous Sky Surface
                'hero_gradient' => 'linear-gradient(135deg, #38BDF8 0%, #0EA5E9 48%, #0284C7 100%)',
                'hover_shadow' => 'rgba(14, 165, 233, 0.16)',
                'ring_shadow' => 'rgba(56, 189, 248, 0.30)',
                'brand_red' => '#0EA5E9',
                'scale_colors' => [1 => '#075985', 2 => '#0369A1', 3 => '#0284C7', 4 => '#0EA5E9'],
            ],
            self::Sma => [
                'primary' => '#16314A',      // Arctic Harbor Deep Navy (noticeably darker blue than Admin #2563EB)
                'mid' => '#2E4F6B',          // Arctic Harbor Rich Ocean Blue
                'dark' => '#08131F',         // Arctic Harbor Midnight Navy
                'deep' => '#08131F',         // Arctic Harbor Deep Ink
                'ink' => '#08131F',          // Darkest Midnight Navy Ink
                'light' => '#E8EFF3',        // Arctic Harbor Delicate Frost Tint
                'tint_100' => '#E8EFF3',     // Delicate Frost Highlight
                'tint_200' => '#A9BDC9',     // Crisp Arctic Mist Border
                'tint_300' => '#5F7F98',     // Muted Arctic Steel Blue
                'tint_400' => '#5F7F98',     // Arctic Steel Accent
                'soft_border' => '#A9BDC9',  // Mist Blue Soft Border
                'bg_tint' => '#E8EFF3',      // Crisp Frost Ice Background
                'hero_gradient' => 'linear-gradient(135deg, #2E4F6B 0%, #16314A 50%, #08131F 100%)',
                'hover_shadow' => 'rgba(22, 49, 74, 0.18)',
                'ring_shadow' => 'rgba(46, 79, 107, 0.28)',
                'brand_red' => '#16314A',
                'scale_colors' => [1 => '#08131F', 2 => '#16314A', 3 => '#2E4F6B', 4 => '#5F7F98'],
            ],
        };
    }

    /**
     * Navigation label for the Archive Drive menu per school unit.
     * Customize a specific unit (e.g., `self::Smp => 'Berkas Sekolah'`) here without affecting other units.
     */
    public function driveLabel(): string
    {
        return match ($this) {
            self::Smp => 'Drive Sekolah',
            default => 'Drive Sekolah',
        };
    }

    /**
     * Navigation label for the Prediction Wizard menu per school unit.
     */
    public function simulationLabel(): string
    {
        return match ($this) {
            self::Smp => 'Simulasi Nilai',
            default => 'Simulasi Nilai',
        };
    }

    /**
     * Navigation label for the Simulation History menu per school unit.
     */
    public function historyLabel(): string
    {
        return match ($this) {
            self::Smp => 'Riwayat & Hasil',
            default => 'Riwayat & Hasil',
        };
    }
}
