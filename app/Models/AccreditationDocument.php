<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Enums\Jenjang;
use App\Models\Concerns\BelongsToSchoolUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccreditationDocument extends Model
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
        'prediction_id',
        'regulation_component_id',
        'regulation_criterion_id',
        'archive_file_id',
        'source_type',
        'jenjang',
        'standard_component',
        'indicator_code',
        'document_title',
        'description',
        'self_score',
        'file_path',
        'file_name',
        'file_extension',
        'file_size',
        'is_for_prediction',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
        'academic_year',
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
            'status' => DocumentStatus::class,
            'self_score' => 'decimal:2',
            'file_size' => 'integer',
            'is_for_prediction' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Scope to filter strictly documents designated for accreditation prediction calculation.
     */
    public function scopeForPrediction(Builder $query): Builder
    {
        return $query->where('is_for_prediction', true);
    }

    /**
     * Operator who uploaded this document.
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Regulation guideline referenced by this document.
     */
    public function regulation(): BelongsTo
    {
        return $this->belongsTo(AssessmentRegulation::class, 'regulation_id');
    }

    /**
     * Admin who reviewed/monitored this document.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Prediction run this document was submitted for.
     */
    public function prediction(): BelongsTo
    {
        return $this->belongsTo(AccreditationPrediction::class, 'prediction_id');
    }

    /**
     * BAN-PDM component linked to this prediction document.
     */
    public function component(): BelongsTo
    {
        return $this->belongsTo(RegulationComponent::class, 'regulation_component_id');
    }

    /**
     * BAN-PDM criterion (butir) linked to this prediction document.
     */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(RegulationCriterion::class, 'regulation_criterion_id');
    }

    /**
     * Source private Drive file if picked from internal archive.
     */
    public function archiveFile(): BelongsTo
    {
        return $this->belongsTo(ArchiveFile::class, 'archive_file_id');
    }

    /**
     * Human readable file size.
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
}
