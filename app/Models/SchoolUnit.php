<?php

namespace App\Models;

use App\Enums\Jenjang;
use App\Enums\RegulationScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SchoolUnit extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'master_unit_id',
        'code',
        'master_code',
        'jenjang',
        'master_jenjang',
        'regulation_scope',
        'name',
        'npsn',
        'headmaster_name',
        'phone',
        'email',
        'address',
        'student_count',
        'staff_count',
        'logo_path',
        'theme_color',
        'is_active',
        'master_synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenjang' => Jenjang::class,
            'regulation_scope' => RegulationScope::class,
            'is_active' => 'boolean',
            'student_count' => 'integer',
            'staff_count' => 'integer',
            'master_synced_at' => 'datetime',
        ];
    }

    /**
     * Scope query to order school units canonically from TPA through SMA.
     */
    public function scopeOrderedByJenjang(Builder $query): Builder
    {
        return $query
            ->orderByRaw(Jenjang::orderSqlCase('jenjang'))
            ->orderBy('id');
    }

    /**
     * Short display code aligned with BAN-PDM accreditation terminology (TPA, PAUD, TK, SD, SMP, SMA).
     * Database columns (code, master_code) remain intact for Master Data API integration.
     */
    public function displayCode(): string
    {
        return $this->jenjang->label();
    }

    /**
     * Canonical Master Data unit code preserved for outbound Yayasan API payloads.
     */
    public function masterCode(): string
    {
        return $this->master_code ?: $this->jenjang->label();
    }

    /**
     * Presentation unit name mapped cleanly for SIAKRE UI without altering synced MDM database values.
     */
    public function displayName(): string
    {
        return match ($this->jenjang) {
            Jenjang::Tpa, Jenjang::Paud => $this->jenjang->displayUnitName(),
            default => $this->name ?: $this->jenjang->displayUnitName(),
        };
    }

    /**
     * Find or initialize the canonical SchoolUnit record for a given Jenjang.
     */
    public static function resolveForJenjang(Jenjang $jenjang, ?string $name = null, ?string $npsn = null): self
    {
        $theme = $jenjang->themeColors();
        $defaultName = $jenjang === Jenjang::Sd ? 'SD Terpadu Putra Harapan' : ($jenjang->label().' Putra Harapan');

        $unit = static::firstOrCreate(
            ['code' => $jenjang->value],
            [
                'jenjang' => $jenjang,
                'regulation_scope' => $jenjang->regulationScope(),
                'name' => $name ?: $defaultName,
                'npsn' => $npsn,
                'logo_path' => match ($jenjang) {
                    Jenjang::Tpa, Jenjang::Paud, Jenjang::Tk => 'images/logo-paud-putra-harapan.png',
                    Jenjang::Sd => 'images/logo-sd-putra-harapan.jpg',
                    Jenjang::Smp => 'images/logo-smp-putra-harapan.jpg',
                    Jenjang::Sma => 'images/logo-sma-putra-harapan.jpg',
                },
                'theme_color' => $theme['primary'],
                'is_active' => true,
            ]
        );

        $updates = [];
        if ($name !== null && trim($name) !== '' && $unit->name !== trim($name)) {
            $updates['name'] = trim($name);
        }
        if ($npsn !== null && trim($npsn) !== '' && $unit->npsn !== trim($npsn)) {
            $updates['npsn'] = trim($npsn);
        }
        if (! empty($updates)) {
            $unit->update($updates);
        }

        return $unit;
    }

    /**
     * Historical and active SISPENA operator assignments for this school unit.
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(OperatorAssignment::class, 'school_unit_id')->latest('id');
    }

    /**
     * Current active SISPENA operator assignment (legacy/single reference).
     */
    public function activeAssignment(): HasOne
    {
        return $this->hasOne(OperatorAssignment::class, 'school_unit_id')
            ->where('is_active', true)
            ->latestOfMany();
    }

    /**
     * All active SISPENA operators currently assigned to collaborate on this school unit.
     */
    public function activeAssignments(): HasMany
    {
        return $this->hasMany(OperatorAssignment::class, 'school_unit_id')
            ->where('is_active', true)
            ->orderBy('id');
    }

    /**
     * User IDs currently linked to this school unit (used for resolving legacy null school_unit_id drive rows).
     *
     * @return list<int>
     */
    public function memberUserIds(): array
    {
        return User::query()
            ->where('school_unit_id', $this->id)
            ->orWhere(function (Builder $q): void {
                $q->whereNull('school_unit_id')->where('jenjang', $this->jenjang->value);
            })
            ->orWhereHas('operatorAssignments', function (Builder $q): void {
                $q->where('school_unit_id', $this->id)->where('is_active', true);
            })
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Private archive folders belonging to this school unit.
     */
    public function archiveFolders(): HasMany
    {
        return $this->hasMany(ArchiveFolder::class, 'school_unit_id');
    }

    /**
     * Private archive files belonging to this school unit.
     */
    public function archiveFiles(): HasMany
    {
        return $this->hasMany(ArchiveFile::class, 'school_unit_id');
    }

    /**
     * SAW accreditation predictions belonging to this school unit.
     */
    public function predictions(): HasMany
    {
        return $this->hasMany(AccreditationPrediction::class, 'school_unit_id');
    }

    /**
     * Accreditation documents submitted on behalf of this school unit.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(AccreditationDocument::class, 'school_unit_id');
    }
}
