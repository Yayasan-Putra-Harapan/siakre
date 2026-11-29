<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegulationCriterion extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'regulation_criteria';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'regulation_component_id',
        'code',
        'title',
        'weight',
        'required_document_note',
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
     * Parent regulation component.
     */
    public function component(): BelongsTo
    {
        return $this->belongsTo(RegulationComponent::class, 'regulation_component_id');
    }

    /**
     * Rating 1-4 indicator questions under this criterion.
     */
    public function questions(): HasMany
    {
        return $this->hasMany(RegulationQuestion::class, 'regulation_criterion_id')->orderBy('sort_order');
    }
}
