<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\Jenjang;
use App\Models\Concerns\BelongsToSchoolUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccreditationPrediction extends Model
{
    use BelongsToSchoolUnit, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'school_unit_id',
        'regulation_id',
        'regulation_title_snapshot',
        'regulation_number_snapshot',
        'regulation_year_snapshot',
        'jenjang',
        'academic_year',
        'title',
        'current_step',
        'current_component_order',
        'status',
        'admin_sync_status',
        'final_score',
        'predicted_grade',
        'saw_breakdown',
        'recommendations',
        'submitted_to_admin_at',
        'calculated_at',
        'archived_at',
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
            'regulation_year_snapshot' => 'integer',
            'current_component_order' => 'integer',
            'final_score' => 'decimal:3',
            'saw_breakdown' => 'array',
            'recommendations' => 'array',
            'submitted_to_admin_at' => 'datetime',
            'calculated_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Operator who created this accreditation prediction.
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Active BAN-PDM guideline used for this calculation.
     */
    public function regulation(): BelongsTo
    {
        return $this->belongsTo(AssessmentRegulation::class, 'regulation_id');
    }

    /**
     * Prediction documents submitted per BAN-PDM criterion in this run.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(AccreditationDocument::class, 'prediction_id');
    }

    /**
     * Rating 1-4 self-assessment answers recorded in this run.
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AccreditationPredictionAnswer::class, 'prediction_id');
    }

    /**
     * Scope query to only include predictions that have been submitted to admin.
     * Prevents empty draft sessions from appearing in admin monitoring before documents & answers are submitted.
     */
    public function scopeSubmittedToAdmin(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNotNull('submitted_to_admin_at')
                ->orWhereIn('admin_sync_status', ['submitted', 'all_valid', 'has_revision'])
                ->orWhere(function (Builder $sub): void {
                    $sub->where('status', '!=', 'draft')
                        ->whereHas('documents');
                })
                ->orWhereHas('documents');
        });
    }

    /**
     * Scope query to active (non-archived) predictions currently in use.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Scope query to archived predictions stored away from the active history list.
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Determine whether this prediction is currently archived.
     */
    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * Determine whether an unfinished draft belongs to an outdated/inactive BAN-PDM regulation
     * and must therefore be deleted & replaced with a simulation using the current active regulation.
     */
    public function isOutdatedDraft(?AssessmentRegulation $activeRegulation = null, bool $activeRegulationResolved = false): bool
    {
        if ($this->status !== 'draft') {
            return false;
        }

        if (! $this->regulation_id) {
            return true;
        }

        $resolvedActive = $activeRegulationResolved
            ? $activeRegulation
            : ($activeRegulation ?? ($this->jenjang ? AssessmentRegulation::activeForJenjang($this->jenjang) : null));

        if ($resolvedActive === null) {
            return true;
        }

        return (int) $this->regulation_id !== (int) $resolvedActive->id;
    }

    /**
     * Synchronize aggregated admin verification state from child prediction documents.
     */
    public function syncAdminVerificationStatus(): void
    {
        $docs = $this->documents()->get(['id', 'status']);

        if ($docs->isEmpty()) {
            return;
        }

        $hasRevision = $docs->contains(static fn (AccreditationDocument $d): bool => $d->status === DocumentStatus::Revisi);
        $allValid = $docs->every(static fn (AccreditationDocument $d): bool => $d->status === DocumentStatus::Valid);

        if ($hasRevision) {
            $syncStatus = 'has_revision';
        } elseif ($allValid) {
            $syncStatus = 'all_valid';
        } else {
            $syncStatus = 'submitted';
        }

        $this->update(['admin_sync_status' => $syncStatus]);
    }

    /**
     * UI badge metadata for admin synchronization status.
     *
     * @return array{label: string, classes: string}
     */
    public function adminSyncBadge(): array
    {
        return match ($this->admin_sync_status) {
            'all_valid' => ['label' => 'Semua Dokumen ACC', 'classes' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'has_revision' => ['label' => 'Ada Catatan Revisi Admin', 'classes' => 'bg-rose-50 text-rose-700 border-rose-200'],
            'submitted' => ['label' => 'Menunggu Verifikasi Admin', 'classes' => 'bg-amber-50 text-amber-700 border-amber-200'],
            default => ['label' => 'Belum Dikirim ke Admin', 'classes' => 'bg-slate-100 text-slate-600 border-slate-200'],
        };
    }

    /**
     * UI badge styling matching predicted accreditation grade.
     */
    public function gradeBadgeClasses(): string
    {
        $grade = (string) $this->predicted_grade;

        if (str_starts_with($grade, 'A')) {
            return 'text-emerald-700 bg-emerald-50 border-emerald-200';
        }

        if (str_starts_with($grade, 'B')) {
            return 'text-blue-700 bg-blue-50 border-blue-200';
        }

        if (str_starts_with($grade, 'C')) {
            return 'text-amber-700 bg-amber-50 border-amber-200';
        }

        return 'text-rose-700 bg-rose-50 border-rose-200';
    }
}
