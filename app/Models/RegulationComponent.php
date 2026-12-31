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
        'assessment_note',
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

    /**
     * Return the configured explanation/note when a component has no criteria,
     * falling back to the standard BAN-PDM National Assessment note if unset.
     */
    public function resolvedEmptyCriteriaNote(): string
    {
        $note = trim((string) ($this->assessment_note ?? ''));

        return $note !== ''
            ? $note
            : 'Diperhitungkan dari Hasil Analisis Asesmen Nasional';
    }

    /**
     * Return deduplicated required physical evidence items for this component,
     * excluding items already listed in earlier components when regulation components are available.
     *
     * @param  iterable<int, self>|null  $allComponents
     * @return list<string>
     */
    public function uniqueEvidenceItems(?iterable $allComponents = null): array
    {
        $byCriterion = $this->deduplicatedEvidenceByCriterion($allComponents);
        $items = [];

        foreach ($this->criteria as $criterion) {
            foreach (self::splitEvidenceNote($byCriterion[$criterion->id] ?? '') as $part) {
                $items[] = $part;
            }
        }

        return $items;
    }

    /**
     * Return per-criterion evidence note strings with duplicates already listed in earlier criteria
     * (including criteria from earlier components in the regulation) removed.
     *
     * @param  iterable<int, self>|null  $allComponents
     * @return array<int, string>
     */
    public function deduplicatedEvidenceByCriterion(?iterable $allComponents = null): array
    {
        $orderedComponents = $this->resolveOrderedRegulationComponents($allComponents);
        $seen = [];
        $byCriterion = [];

        foreach ($orderedComponents as $component) {
            foreach ($component->criteria as $criterion) {
                $uniqueParts = [];
                foreach (self::splitEvidenceNote($criterion->required_document_note) as $part) {
                    $normKey = self::normalizeEvidenceKey($part);
                    if ($normKey !== '' && ! isset($seen[$normKey])) {
                        $seen[$normKey] = true;
                        $uniqueParts[] = $part;
                    }
                }
                $byCriterion[$criterion->id] = implode('; ', $uniqueParts);
            }
        }

        return $byCriterion;
    }

    /**
     * Resolve all components in regulation order for cross-component deduplication, falling back to this component.
     *
     * @param  iterable<int, self>|null  $allComponents
     * @return list<self>
     */
    private function resolveOrderedRegulationComponents(?iterable $allComponents = null): array
    {
        if ($allComponents !== null) {
            $list = [];
            foreach ($allComponents as $comp) {
                if ($comp instanceof self) {
                    $list[] = $comp;
                }
            }
            if (! empty($list)) {
                return $list;
            }
        }

        if ($this->relationLoaded('regulation') && $this->regulation && $this->regulation->relationLoaded('components')) {
            return $this->regulation->components->sortBy('sort_order')->values()->all();
        }

        return [$this];
    }

    /**
     * Split a raw required_document_note string into clean individual items.
     *
     * @return list<string>
     */
    private static function splitEvidenceNote(?string $note): array
    {
        $raw = trim((string) $note);
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[;\r\n]+/', $raw) ?: [];
        $cleaned = [];
        foreach ($parts as $part) {
            $trimmed = trim($part, " \t\n\r\0\x0B.;,");
            if ($trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        return $cleaned;
    }

    /**
     * Normalize an evidence item string for case-insensitive duplicate detection.
     */
    private static function normalizeEvidenceKey(string $item): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($item, " \t\n\r\0\x0B.;,")) ?? '';

        return mb_strtolower($collapsed);
    }
}
