<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccreditationPredictionAnswer extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'prediction_id',
        'regulation_component_id',
        'regulation_criterion_id',
        'regulation_question_id',
        'rating',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    /**
     * Parent prediction session.
     */
    public function prediction(): BelongsTo
    {
        return $this->belongsTo(AccreditationPrediction::class, 'prediction_id');
    }

    /**
     * Regulation component answered.
     */
    public function component(): BelongsTo
    {
        return $this->belongsTo(RegulationComponent::class, 'regulation_component_id');
    }

    /**
     * Regulation criterion answered.
     */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(RegulationCriterion::class, 'regulation_criterion_id');
    }

    /**
     * Regulation evaluation question answered.
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(RegulationQuestion::class, 'regulation_question_id');
    }
}

