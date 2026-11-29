<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegulationComponent extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'assessment_regulation_id',
        'code',
        'name',
        'weight',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:4',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Parent assessment regulation.
     */
    public function regulation(): BelongsTo
    {
        return $this->belongsTo(AssessmentRegulation::class, 'assessment_regulation_id');
    }

    /**
     * Criteria / items inside this component.
     */
    public function criteria(): HasMany
    {
        return $this->hasMany(RegulationCriterion::class, 'regulation_component_id')->orderBy('sort_order');
    }
}
