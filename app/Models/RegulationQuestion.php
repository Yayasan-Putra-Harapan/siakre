<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegulationQuestion extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'regulation_criterion_id',
        'question_text',
        'scale_1_label',
        'scale_2_label',
        'scale_3_label',
        'scale_4_label',
        'is_auto_generated',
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
            'is_auto_generated' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Parent regulation criterion.
     */
    public function criterion(): BelongsTo
    {
        return $this->belongsTo(RegulationCriterion::class, 'regulation_criterion_id');
    }
}

