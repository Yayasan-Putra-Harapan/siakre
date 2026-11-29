<?php

namespace App\Models;

use App\Enums\Jenjang;
use App\Enums\RegulationScope;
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
        'code',
        'jenjang',
        'regulation_scope',
        'name',
        'npsn',
        'logo_path',
        'theme_color',
        'is_active',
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
        ];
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
                'logo_path' => $jenjang === Jenjang::Sd ? 'images/logo-sd-putra-harapan.jpg' : 'images/logo-putra-harapan.png',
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
     * Current active SISPENA operator assignment holding access to this school unit.
     */
    public function activeAssignment(): HasOne
    {
        return $this->hasOne(OperatorAssignment::class, 'school_unit_id')
            ->where('is_active', true)
            ->latestOfMany();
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
