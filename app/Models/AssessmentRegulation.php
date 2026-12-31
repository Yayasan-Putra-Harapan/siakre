<?php

namespace App\Models;

use App\Enums\Jenjang;
use App\Enums\RegulationScope;
use App\Enums\RegulationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class AssessmentRegulation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'regulation_number',
        'year',
        'jenjang',
        'input_mode',
        'category',
        'description',
        'scoring_rules',
        'extracted_raw_text',
        'file_path',
        'file_name',
        'file_extension',
        'file_size',
        'is_active',
        'status',
        'uploaded_by',
        'approved_at',
        'approved_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_active' => 'boolean',
            'file_size' => 'integer',
            'scoring_rules' => 'array',
            'status' => RegulationStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Scope for active and approved regulations.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('status', RegulationStatus::Active->value);
    }

    /**
     * Scope for draft regulations awaiting review/approval.
     */
    public function scopeDrafts(Builder $query): Builder
    {
        return $query->where('status', RegulationStatus::Draft->value);
    }

    /**
     * Scope for historical archived regulations.
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', RegulationStatus::Archived->value);
    }

    /**
     * Scope to filter by BAN-PDM jenjang scope ('paud' or 'dasmen').
     */
    public function scopeForJenjang(Builder $query, ?string $jenjang): Builder
    {
        if (! $jenjang || $jenjang === 'semua') {
            return $query;
        }

        return $query->where('jenjang', $jenjang);
    }

    /**
     * Structured BAN-PDM components under this regulation.
     */
    public function components(): HasMany
    {
        return $this->hasMany(RegulationComponent::class, 'assessment_regulation_id')->orderBy('sort_order');
    }

    /**
     * Admin user who created/uploaded the regulation.
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Admin user who approved/activated the regulation.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Accreditation documents linked to this regulation.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(AccreditationDocument::class, 'regulation_id');
    }

    /**
     * Approve and activate this regulation while moving any prior active regulation
     * in the same scope (or globally if configured) into history ('archived').
     */
    public function activateBy(int $adminUserId): void
    {
        DB::transaction(function () use ($adminUserId): void {
            self::where('jenjang', $this->jenjang)
                ->where('id', '!=', $this->id)
                ->where(function (Builder $q): void {
                    $q->where('status', RegulationStatus::Active->value)
                        ->orWhere('is_active', true);
                })
                ->update([
                    'status' => RegulationStatus::Archived->value,
                    'is_active' => false,
                ]);

            $this->update([
                'status' => RegulationStatus::Active->value,
                'is_active' => true,
                'approved_at' => now(),
                'approved_by' => $adminUserId,
            ]);
        });
    }

    /**
     * Check whether this regulation has at least one component, criterion, and question.
     */
    /**
     * Check whether this regulation has at least one component, at least one criterion overall,
     * and at least one question on every defined criterion (components without criteria are allowed).
     */
    public function hasCompleteStructure(): bool
    {
        $this->loadMissing('components.criteria.questions');

        if ($this->components->isEmpty()) {
            return false;
        }

        $totalCriteria = 0;

        foreach ($this->components as $component) {
            if ($component->criteria->isEmpty()) {
                if (trim((string) ($component->assessment_note ?? '')) === '') {
                    return false;
                }

                continue;
            }

            foreach ($component->criteria as $criterion) {
                $totalCriteria++;

                if ($criterion->questions->isEmpty()) {
                    return false;
                }
            }
        }

        return $totalCriteria > 0;
    }

    /**
     * Human readable file size (e.g. 2.4 MB).
     */
    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = $this->file_size;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }

    /**
     * Human-readable BAN-PDM target scope label.
     */
    public function getScopeLabelAttribute(): string
    {
        $scope = RegulationScope::tryFrom($this->jenjang);

        return $scope ? $scope->fullDescription() : strtoupper($this->jenjang);
    }

    /**
     * Badge CSS classes for jenjang scope.
     */
    public function getJenjangBadgeAttribute(): string
    {
        $scope = RegulationScope::tryFrom($this->jenjang);

        return $scope ? $scope->badgeClasses() : 'bg-slate-100 text-slate-800 border-slate-200';
    }

    /**
     * Find the single active BAN-PDM regulation for a school jenjang ('tpa'/'paud'/'tk' -> paud, 'sd'/'smp'/'sma' -> dasmen).
     */
    public static function activeForJenjang(string|Jenjang $schoolJenjang): ?self
    {
        $jenjangEnum = $schoolJenjang instanceof Jenjang
            ? $schoolJenjang
            : Jenjang::tryFrom($schoolJenjang);

        $targetScope = ($jenjangEnum?->regulationScope() ?? RegulationScope::Dasmen)->value;

        return self::active()
            ->where('jenjang', $targetScope)
            ->latest('approved_at')
            ->latest('id')
            ->first();
    }

    /**
     * Predict accreditation grade from a numeric score using this regulation's thresholds.
     *
     * @return array{label: string, badge: string}
     */
    public static function predictGrade(float $score, ?self $regulation = null): array
    {
        $rules = $regulation?->scoring_rules ?? [];
        $gradeAMin = (float) ($rules['grade_a_min'] ?? 91);
        $gradeBMin = (float) ($rules['grade_b_min'] ?? 81);
        $gradeCMin = (float) ($rules['grade_c_min'] ?? 71);

        if ($score >= $gradeAMin) {
            return [
                'label' => 'A (Unggul)',
                'badge' => 'text-emerald-700 bg-emerald-50 border-emerald-200',
            ];
        }

        if ($score >= $gradeBMin) {
            return [
                'label' => 'B (Baik)',
                'badge' => 'text-blue-700 bg-blue-50 border-blue-200',
            ];
        }

        if ($score >= $gradeCMin) {
            return [
                'label' => 'C (Cukup Baik)',
                'badge' => 'text-amber-700 bg-amber-50 border-amber-200',
            ];
        }

        return [
            'label' => 'Tidak Terakreditasi (TT)',
            'badge' => 'text-rose-700 bg-rose-50 border-rose-200',
        ];
    }
}
