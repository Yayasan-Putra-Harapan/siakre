<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Models\AccreditationDocument;
use App\Models\AccreditationPrediction;
use App\Models\User;
use App\Notifications\PredictionSubmittedNotification;
use App\Services\NotificationSyncService;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SyncPredictionSubmissionToAdminJob
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $predictionId,
        public readonly bool $isResubmission = false,
    ) {}

    /**
     * Synchronize uploaded prediction documents & criterion scores asynchronously to Admin monitoring & notifications.
     */
    public function handle(): void
    {
        $prediction = AccreditationPrediction::with(['operator', 'documents', 'answers'])
            ->find($this->predictionId);

        if (! $prediction || ! $prediction->operator) {
            return;
        }

        // Compute honest self-score (0..100) per criterion and per component from the operator's 1-4 ratings
        $criterionRatings = [];
        $componentRatings = [];
        foreach ($prediction->answers as $answer) {
            $criterionRatings[$answer->regulation_criterion_id][] = (int) $answer->rating;
            $componentRatings[$answer->regulation_component_id][] = (int) $answer->rating;
        }

        foreach ($prediction->documents as $doc) {
            /** @var AccreditationDocument $doc */
            $ratings = $doc->regulation_criterion_id
                ? ($criterionRatings[$doc->regulation_criterion_id] ?? [])
                : ($componentRatings[$doc->regulation_component_id] ?? []);

            $computedScore = ! empty($ratings)
                ? round(((array_sum($ratings) / count($ratings)) / 4.0) * 100, 2)
                : $doc->self_score;

            $doc->update([
                'is_for_prediction' => true,
                'self_score' => $computedScore,
            ]);
        }

        $prediction->syncAdminVerificationStatus();

        $admins = User::where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->get();

        $docsCount = $prediction->documents->count();
        foreach ($admins as $admin) {
            NotificationSyncService::pruneAdminSimulationSubmission($admin, $prediction->id);

            $admin->notify(new PredictionSubmittedNotification(
                $prediction,
                $prediction->operator,
                $docsCount,
                $this->isResubmission
            ));
        }
    }
}
