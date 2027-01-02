<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Models\AccreditationDocument;
use App\Models\AssessmentRegulation;
use App\Models\RegulationComponent;
use App\Models\RegulationCriterion;
use Illuminate\Support\Collection;

class SawCalculationService
{
    /**
     * Normalize SAW weights across all Criteria (C_1 .. C_N), applying Equal Weighting (Asumsi Laplace: round(1 / N, 4))
     * when no weights are defined, or falling back to component-level weights if only components are weighted.
     *
     * @param  Collection<int, RegulationComponent>  $components
     * @return array{
     *     weight_mode: string,
     *     criteria_count: int,
     *     total_raw_weight: float,
     *     missing_weights_count: int,
     *     criteria: array<int, array{raw_weight: ?float, normalized_weight: float, percentage: float}>,
     *     components: array<int, array{raw_weight: ?float, normalized_weight: float, percentage: float}>
     * }
     */
    public function normalizeWeights(Collection $components): array
    {
        $allCriteria = collect();
        foreach ($components as $component) {
            foreach ($component->criteria as $criterion) {
                $allCriteria->push(['component' => $component, 'criterion' => $criterion]);
            }
        }

        $criteriaCount = $allCriteria->count();
        $critWithWeightCount = $allCriteria->filter(
            static fn (array $item): bool => $item['criterion']->weight !== null && (float) $item['criterion']->weight > 0
        )->count();

        $totalCritRaw = (float) $allCriteria->sum(
            static fn (array $item): float => max(0.0, (float) ($item['criterion']->weight ?? 0))
        );
        $totalCompRaw = (float) $components->sum(
            static fn (RegulationComponent $comp): float => $comp->criteria->isNotEmpty()
                ? max(0.0, (float) ($comp->weight ?? 0))
                : 0.0
        );

        $criteriaWeights = [];
        $componentTotals = [];
        $weightMode = 'equal_weighting';
        $missingWeightsCount = 0;

        if ($criteriaCount > 0 && $totalCritRaw > 0) {
            $allCriteriaWeighted = ($critWithWeightCount === $criteriaCount);
            $missingWeightsCount = $criteriaCount - $critWithWeightCount;
            $isDecimalUnitSum = $allCriteriaWeighted && abs($totalCritRaw - 1.0) <= 0.005;

            $expectedEqual = round(1 / $criteriaCount, 4);
            $firstPositiveWeight = (float) ($allCriteria->first()['criterion']->weight ?? 0);
            $allSamePositiveWeight = $allCriteriaWeighted
                && $firstPositiveWeight > 0
                && $allCriteria->every(
                    static fn (array $item): bool => abs((float) $item['criterion']->weight - $firstPositiveWeight) <= 0.0005
                );
            $looksEqual = $allSamePositiveWeight;
            $weightMode = $looksEqual ? 'equal_weighting' : 'custom_criterion';

            foreach ($allCriteria as $item) {
                /** @var RegulationCriterion $criterion */
                $criterion = $item['criterion'];
                /** @var RegulationComponent $component */
                $component = $item['component'];

                $raw = $criterion->weight !== null ? (float) $criterion->weight : null;
                if ($raw === null || $raw <= 0) {
                    $normalized = 0.0;
                } elseif ($allSamePositiveWeight) {
                    // Uniform positive weights across all active criteria always use Laplace Equal Weighting round(1/N, 4)
                    $normalized = $expectedEqual;
                } elseif ($isDecimalUnitSum) {
                    // Use exact stored unit weight without distorting custom unit weights
                    $normalized = $raw;
                } else {
                    $normalized = $raw / $totalCritRaw;
                }

                $criteriaWeights[$criterion->id] = [
                    'raw_weight' => $raw,
                    'normalized_weight' => round($normalized, 6),
                    'percentage' => round($normalized * 100, 2),
                ];

                $componentTotals[$component->id] = ($componentTotals[$component->id] ?? 0.0) + $normalized;
            }
        } elseif ($totalCompRaw > 0) {
            $weightMode = 'component_distributed';
            $missingWeightsCount = $criteriaCount;

            foreach ($components as $component) {
                if ($component->criteria->isEmpty()) {
                    continue;
                }

                $compRaw = $component->weight !== null ? (float) $component->weight : null;
                $compNorm = ($compRaw !== null && $compRaw > 0) ? ($compRaw / $totalCompRaw) : 0.0;
                $compCriteriaCount = $component->criteria->count();
                $perCriterionWeight = $compNorm / $compCriteriaCount;

                $componentTotals[$component->id] = $compNorm;

                foreach ($component->criteria as $criterion) {
                    $criteriaWeights[$criterion->id] = [
                        'raw_weight' => null,
                        'normalized_weight' => round($perCriterionWeight, 6),
                        'percentage' => round($perCriterionWeight * 100, 2),
                    ];
                }
            }
        } else {
            // Equal Weighting (Asumsi Laplace): W_j = round(1 / N, 4)
            $weightMode = 'equal_weighting';
            $missingWeightsCount = $criteriaCount;
            $equalWeight = $criteriaCount > 0 ? round(1 / $criteriaCount, 4) : 0.0;

            foreach ($allCriteria as $item) {
                /** @var RegulationCriterion $criterion */
                $criterion = $item['criterion'];
                /** @var RegulationComponent $component */
                $component = $item['component'];

                $criteriaWeights[$criterion->id] = [
                    'raw_weight' => null,
                    'normalized_weight' => $equalWeight,
                    'percentage' => round($equalWeight * 100, 2),
                ];

                $componentTotals[$component->id] = ($componentTotals[$component->id] ?? 0.0) + $equalWeight;
            }
        }

        $componentWeights = [];
        foreach ($components as $component) {
            $compNorm = $componentTotals[$component->id] ?? 0.0;
            $componentWeights[$component->id] = [
                'raw_weight' => $component->weight !== null ? (float) $component->weight : null,
                'normalized_weight' => round($compNorm, 4),
                'percentage' => round($compNorm * 100, 2),
            ];
        }

        $effectiveTotalRaw = $totalCritRaw > 0 ? $totalCritRaw : $totalCompRaw;

        return [
            'weight_mode' => $weightMode,
            'criteria_count' => $criteriaCount,
            'total_raw_weight' => round($effectiveTotalRaw, 4),
            'missing_weights_count' => $missingWeightsCount,
            'criteria' => $criteriaWeights,
            'components' => $componentWeights,
        ];
    }

    /**
     * Backward-compatible wrapper returning normalized weights structure.
     *
     * @param  Collection<int, RegulationComponent>  $components
     * @return array<string, mixed>
     */
    public function normalizeComponentWeights(Collection $components): array
    {
        return $this->normalizeWeights($components);
    }

    /**
     * Calculate final SAW preference score (0-100 scale) at criterion level (C_1 .. C_N) from rating 1-4 answers.
     * Since all BAN-PDM accreditation criteria are Benefit attributes: r_ij = X_ij / 4.
     * Final Preference: V_i = sum(W_j * r_ij) * 100.
     *
     * @param  array<int, int|float>  $questionRatings  Map of regulation_question_id => rating (1..4)
     * @return array{
     *     final_score: float,
     *     predicted_grade: array{label: string, badge: string},
     *     weight_mode: string,
     *     criteria_scores: array<int, array{code: ?string, title: string, avg_rating: float, normalized_r: float, weight: float, weighted_contribution: float}>,
     *     component_scores: array<int, array{name: string, avg_rating: float, normalized_score: float, weight_pct: float, weighted_contribution: float}>
     * }
     */
    public function calculateScore(AssessmentRegulation $regulation, array $questionRatings): array
    {
        $regulation->loadMissing('components.criteria.questions');
        $weightSummary = $this->normalizeWeights($regulation->components);

        $finalScore = 0.0;
        $criteriaScores = [];
        $componentScores = [];

        foreach ($regulation->components as $component) {
            $compRatings = [];
            $compContribution = 0.0;

            foreach ($component->criteria as $criterion) {
                $critRatings = [];
                foreach ($criterion->questions as $question) {
                    if (isset($questionRatings[$question->id])) {
                        $rating = max(1.0, min(4.0, (float) $questionRatings[$question->id]));
                        $critRatings[] = $rating;
                        $compRatings[] = $rating;
                    }
                }

                $avgRating = ! empty($critRatings) ? (array_sum($critRatings) / count($critRatings)) : 0.0;
                // Benefit attribute normalization: r_ij = X_ij / 4 (max questionnaire scale = 4)
                $normalizedR = $avgRating / 4.0;
                $weightFactor = $weightSummary['criteria'][$criterion->id]['normalized_weight'] ?? 0.0;
                $contribution = ($weightFactor * $normalizedR) * 100;

                $finalScore += $contribution;
                $compContribution += $contribution;

                $criteriaScores[$criterion->id] = [
                    'component_id' => $component->id,
                    'component_order' => $component->sort_order,
                    'code' => $criterion->code,
                    'title' => $criterion->title,
                    'avg_rating' => round($avgRating, 2),
                    'normalized_r' => round($normalizedR, 4),
                    'weight' => round($weightFactor, 4),
                    'weighted_contribution' => round($contribution, 4),
                ];
            }

            $compAvgRating = ! empty($compRatings) ? (array_sum($compRatings) / count($compRatings)) : 0.0;

            $componentScores[$component->id] = [
                'name' => $component->name,
                'avg_rating' => round($compAvgRating, 2),
                'normalized_score' => round(($compAvgRating / 4.0) * 100, 2),
                'weight_pct' => $weightSummary['components'][$component->id]['percentage'] ?? 0.0,
                'weighted_contribution' => round($compContribution, 3),
            ];
        }

        $roundedFinal = round($finalScore, 3);

        return [
            'final_score' => $roundedFinal,
            'predicted_grade' => AssessmentRegulation::predictGrade($roundedFinal, $regulation),
            'weight_mode' => $weightSummary['weight_mode'],
            'criteria_scores' => $criteriaScores,
            'component_scores' => $componentScores,
        ];
    }

    /**
     * Calculate final SAW preference score directly from criterion-level ratings (1..4) keyed by criterion ID or code.
     * Useful for testing matrix decisions directly against manual tables (e.g. C1..C14).
     *
     * @param  array<int|string, int|float>  $criterionRatings  Map of criterion_id OR criterion->code => rating (1..4)
     * @return array<string, mixed>
     */
    public function calculateScoreFromCriterionValues(AssessmentRegulation $regulation, array $criterionRatings): array
    {
        $regulation->loadMissing('components.criteria.questions');
        $questionRatings = [];

        foreach ($regulation->components as $component) {
            foreach ($component->criteria as $criterion) {
                $rating = $criterionRatings[$criterion->id]
                    ?? ($criterion->code !== null ? ($criterionRatings[$criterion->code] ?? null) : null);

                if ($rating === null) {
                    continue;
                }

                foreach ($criterion->questions as $question) {
                    $questionRatings[$question->id] = $rating;
                }
            }
        }

        return $this->calculateScore($regulation, $questionRatings);
    }

    /**
     * Generate actionable recommendations per component/criterion based on SAW scores,
     * component-level BAN-PDM evidence completeness, and any Admin revision notes.
     *
     * @param  array<string, mixed>  $sawResult
     * @param  Collection<int, AccreditationDocument>  $documents  All documents attached to this prediction
     * @return array{
     *     headline: string,
     *     summary: string,
     *     items: list<array{
     *         priority: string,
     *         component_order: int,
     *         component_name: string,
     *         criterion_code: string,
     *         criterion_title: string,
     *         avg_rating: float,
     *         advice: string,
     *         evidence_target: string,
     *         doc_status: string
     *     }>
     * }
     */
    public function generateRecommendations(AssessmentRegulation $regulation, array $sawResult, Collection $documents): array
    {
        $regulation->loadMissing('components.criteria');

        $finalScore = (float) ($sawResult['final_score'] ?? 0);
        $formattedScore = (string) round($finalScore);
        $gradeLabel = (string) ($sawResult['predicted_grade']['label'] ?? '-');
        $rules = $regulation->scoring_rules ?? [];
        $gradeAMin = (float) ($rules['grade_a_min'] ?? 91);
        $gradeBMin = (float) ($rules['grade_b_min'] ?? 81);
        $gradeCMin = (float) ($rules['grade_c_min'] ?? 71);

        if ($finalScore >= $gradeAMin) {
            $headline = "Capaian sangat baik dengan predikat {$gradeLabel} ({$formattedScore}).";
            $summary = 'Seluruh komponen utama telah memenuhi standar unggul BAN-PDM. Pertahankan kelengkapan bukti fisik dan lakukan pembaruan berkala jika terdapat catatan evaluasi atau saran penyempurnaan.';
        } elseif ($finalScore >= $gradeBMin) {
            $gap = (string) max(1, (int) round($gradeAMin - $finalScore));
            $headline = "Predikat saat ini {$gradeLabel} ({$formattedScore}), terpaut {$gap} poin menuju A (Unggul).";
            $summary = 'Fokuskan peningkatan pada butir-butir dengan rata-rata rating di bawah 3,5 dan perkuat kelengkapan dokumen bukti pada komponen prioritas agar nilai naik ke peringkat A.';
        } elseif ($finalScore >= $gradeCMin) {
            $gap = (string) max(1, (int) round($gradeBMin - $finalScore));
            $headline = "Predikat saat ini {$gradeLabel} ({$formattedScore}), perlu tambahan {$gap} poin untuk mencapai B (Baik).";
            $summary = 'Beberapa kriteria penting masih berada pada skala Kurang / Cukup Baik. Lengkapi bukti dokumen fisik sesuai pedoman BAN-PDM dan perbaiki komponen dengan nilai terendah.';
        } else {
            $gap = (string) max(1, (int) round($gradeCMin - $finalScore));
            $headline = "Skor {$formattedScore} masih berada di kategori {$gradeLabel} (butuh +{$gap} poin menuju C).";
            $summary = 'Diperlukan pembenahan menyeluruh pada syarat dokumen dan implementasi mutu di komponen dengan nilai 1–2 sebelum pengajuan akreditasi resmi.';
        }

        $items = [];
        foreach ($regulation->components->sortBy('sort_order')->values() as $compIdx => $component) {
            $compOrder = $compIdx + 1;
            $compDocs = $documents->filter(
                static fn (AccreditationDocument $d): bool => (int) $d->regulation_component_id === (int) $component->id
            );

            $revisionDocs = $compDocs->filter(
                static fn (AccreditationDocument $d): bool => $d->status === DocumentStatus::Revisi
            );

            if ($revisionDocs->isNotEmpty()) {
                $firstRev = $revisionDocs->first();
                $items[] = [
                    'priority' => 'high',
                    'component_order' => $compOrder,
                    'component_name' => $component->name,
                    'criterion_code' => (string) ($component->code ?: 'K-'.$compOrder),
                    'criterion_title' => 'Perbaikan Berkas '.$component->name,
                    'avg_rating' => 0.0,
                    'advice' => 'Perlu Revisi Admin pada berkas "'.$firstRev->file_name.'": '.($firstRev->admin_notes ?: 'Perbarui berkas bukti komponen ini lalu hitung ulang riwayat.'),
                    'evidence_target' => 'Unggah ulang berkas revisi pada Komponen '.$compOrder,
                    'doc_status' => DocumentStatus::Revisi->label(),
                ];
            } elseif ($compDocs->isEmpty() && $component->criteria->isNotEmpty()) {
                $items[] = [
                    'priority' => 'high',
                    'component_order' => $compOrder,
                    'component_name' => $component->name,
                    'criterion_code' => (string) ($component->code ?: 'K-'.$compOrder),
                    'criterion_title' => 'Kelengkapan Dokumen '.$component->name,
                    'avg_rating' => 0.0,
                    'advice' => 'Belum ada berkas bukti yang diunggah pada Komponen '.$compOrder.'. Segera unggah dokumen pendukung sesuai pedoman BAN-PDM.',
                    'evidence_target' => 'Minimal 1 dokumen bukti komponen '.$component->name,
                    'doc_status' => 'Belum Diunggah',
                ];
            }

            $compDocStatusLabel = $compDocs->isEmpty()
                ? 'Belum Diunggah'
                : ($revisionDocs->isNotEmpty()
                    ? 'Ada Revisi'
                    : ($compDocs->every(static fn (AccreditationDocument $d): bool => $d->status === DocumentStatus::Valid)
                        ? 'Semua Valid'
                        : $compDocs->count().' Berkas Terunggah'));

            foreach ($component->criteria as $criterion) {
                $critScore = $sawResult['criteria_scores'][$criterion->id] ?? null;
                $avgRating = (float) ($critScore['avg_rating'] ?? 0);
                $evidenceTarget = (string) ($criterion->required_document_note ?: 'Dokumen bukti pendukung sesuai pedoman BAN-PDM');

                if ($avgRating < 3.0) {
                    $items[] = [
                        'priority' => 'high',
                        'component_order' => $compOrder,
                        'component_name' => $component->name,
                        'criterion_code' => (string) ($criterion->code ?? $criterion->sort_order),
                        'criterion_title' => $criterion->title,
                        'avg_rating' => $avgRating,
                        'advice' => 'Nilai kriteria ini masih rendah (rata-rata '.number_format($avgRating, 1).' dari nilai maksimal 4). Lengkapi praktik nyata dan tambahkan dokumen bukti pendukung pada Komponen '.$compOrder.'.',
                        'evidence_target' => $evidenceTarget,
                        'doc_status' => $compDocStatusLabel,
                    ];
                } elseif ($avgRating < 3.75) {
                    $items[] = [
                        'priority' => 'medium',
                        'component_order' => $compOrder,
                        'component_name' => $component->name,
                        'criterion_code' => (string) ($criterion->code ?? $criterion->sort_order),
                        'criterion_title' => $criterion->title,
                        'avg_rating' => $avgRating,
                        'advice' => 'Nilai kriteria ini sudah cukup baik (rata-rata '.number_format($avgRating, 1).' dari nilai maksimal 4), masih dapat ditingkatkan ke nilai 4 (Sangat Baik) dengan melengkapi bukti pendukung di Komponen '.$compOrder.'.',
                        'evidence_target' => $evidenceTarget,
                        'doc_status' => $compDocStatusLabel,
                    ];
                }
            }
        }

        // Sort high priority first, then lowest avg_rating first
        usort($items, static function (array $a, array $b): int {
            $rank = ['high' => 0, 'medium' => 1, 'low' => 2];
            $cmp = ($rank[$a['priority']] ?? 2) <=> ($rank[$b['priority']] ?? 2);

            return $cmp !== 0 ? $cmp : ($a['avg_rating'] <=> $b['avg_rating']);
        });

        if (empty($items)) {
            $items[] = [
                'priority' => 'low',
                'component_order' => 1,
                'component_name' => $regulation->components->first()?->name ?? 'Semua Komponen',
                'criterion_code' => 'ALL',
                'criterion_title' => 'Seluruh Butir Kriteria BAN-PDM',
                'avg_rating' => 4.0,
                'advice' => 'Seluruh butir telah mencapai skor maksimal (4.00) dengan kelengkapan dokumen pendukung. Pertahankan konsistensi bukti fisik untuk visitasi asesor.',
                'evidence_target' => 'Arsip dokumen aktif tervalidasi',
                'doc_status' => 'Lengkap',
            ];
        }

        return [
            'headline' => $headline,
            'summary' => $summary,
            'items' => array_slice($items, 0, 10),
        ];
    }
}
