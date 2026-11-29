<?php

namespace App\Services;

use App\Models\AccreditationDocument;
use App\Models\AccreditationPrediction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NotificationSyncService
{
    /**
     * Synchronize database notifications for a user against existing records in Admin and School Unit portals.
     * Any notification pointing to a deleted or inaccessible document/prediction is pruned immediately.
     */
    public static function syncForUser(?User $user): void
    {
        if (! $user) {
            return;
        }

        $notifications = $user->notifications()->get(['id', 'data']);
        if ($notifications->isEmpty()) {
            return;
        }

        $docIds = [];
        $predIds = [];

        foreach ($notifications as $notification) {
            $data = is_array($notification->data) ? $notification->data : [];
            if (! empty($data['document_id'])) {
                $docIds[] = (int) $data['document_id'];
            }
            if (! empty($data['prediction_id'])) {
                $predIds[] = (int) $data['prediction_id'];
            }
        }

        $docIds = array_values(array_unique(array_filter($docIds, static fn (int $id): bool => $id > 0)));
        $predIds = array_values(array_unique(array_filter($predIds, static fn (int $id): bool => $id > 0)));

        /** @var Collection<int, AccreditationDocument> $documents */
        $documents = ! empty($docIds)
            ? AccreditationDocument::with('prediction')->whereIn('id', $docIds)->get()->keyBy('id')
            : collect();

        foreach ($documents as $doc) {
            if ($doc->prediction_id) {
                $predIds[] = (int) $doc->prediction_id;
            }
        }
        $predIds = array_values(array_unique(array_filter($predIds, static fn (int $id): bool => $id > 0)));

        /** @var Collection<int, AccreditationPrediction> $predictions */
        $predictions = ! empty($predIds)
            ? AccreditationPrediction::withCount('documents')->whereIn('id', $predIds)->get()->keyBy('id')
            : collect();

        $staleIds = [];

        foreach ($notifications as $notification) {
            $data = is_array($notification->data) ? $notification->data : [];

            if (! empty($data['document_id'])) {
                $doc = $documents->get((int) $data['document_id']);
                if (! $doc) {
                    $staleIds[] = $notification->id;
                    continue;
                }

                if ($doc->prediction_id && ! ($doc->prediction || $predictions->has((int) $doc->prediction_id))) {
                    $staleIds[] = $notification->id;
                    continue;
                }

                if ($user->isAdmin()) {
                    if (! $doc->is_for_prediction && ! $doc->prediction_id) {
                        $staleIds[] = $notification->id;
                    }
                    continue;
                }

                if (! $doc->isAccessibleBy($user)) {
                    $staleIds[] = $notification->id;
                }

                continue;
            }

            if (! empty($data['prediction_id'])) {
                $prediction = $predictions->get((int) $data['prediction_id']);
                if (! $prediction) {
                    $staleIds[] = $notification->id;
                    continue;
                }

                if ($user->isAdmin()) {
                    $isSubmitted = $prediction->submitted_to_admin_at !== null
                        || in_array($prediction->admin_sync_status, ['submitted', 'all_valid', 'has_revision'], true)
                        || (int) $prediction->documents_count > 0;

                    if (! $isSubmitted) {
                        $staleIds[] = $notification->id;
                    }
                    continue;
                }

                if (! $prediction->isAccessibleBy($user)) {
                    $staleIds[] = $notification->id;
                }
            }
        }

        if (! empty($staleIds)) {
            $user->notifications()->whereIn('id', $staleIds)->delete();
        }
    }

    /**
     * Delete all notifications across Admin and School Users referencing a deleted document.
     */
    public static function deleteForDocument(int $documentId): void
    {
        if ($documentId <= 0) {
            return;
        }

        self::deleteMatchingNotifications(
            static fn (array $data): bool => (int) ($data['document_id'] ?? 0) === $documentId
        );
    }

    /**
     * Delete all notifications across Admin and School Users referencing a deleted prediction or its documents.
     *
     * @param  list<int>  $documentIds
     */
    public static function deleteForPrediction(int $predictionId, array $documentIds = []): void
    {
        $normalizedDocIds = array_values(array_unique(array_map('intval', $documentIds)));

        self::deleteMatchingNotifications(
            static function (array $data) use ($predictionId, $normalizedDocIds): bool {
                $notifPredId = (int) ($data['prediction_id'] ?? 0);
                $notifDocId = (int) ($data['document_id'] ?? 0);

                if ($predictionId > 0 && $notifPredId === $predictionId) {
                    return true;
                }

                return $notifDocId > 0 && in_array($notifDocId, $normalizedDocIds, true);
            }
        );
    }

    /**
     * Delete all notifications tied to an operator account that is being permanently removed.
     */
    public static function deleteForOperator(int $operatorId): void
    {
        if ($operatorId <= 0) {
            return;
        }

        self::deleteMatchingNotifications(
            static fn (array $data): bool => (int) ($data['operator_id'] ?? 0) === $operatorId
        );
    }

    /**
     * Database-agnostic chunked cleanup over notifications JSON payloads.
     *
     * @param  callable(array<string, mixed>): bool  $matcher
     */
    private static function deleteMatchingNotifications(callable $matcher): void
    {
        $idsToDelete = [];

        DB::table('notifications')
            ->select(['id', 'data'])
            ->orderBy('id')
            ->chunk(500, function (Collection $rows) use ($matcher, &$idsToDelete): void {
                foreach ($rows as $row) {
                    $decoded = json_decode((string) $row->data, true);
                    if (is_array($decoded) && $matcher($decoded)) {
                        $idsToDelete[] = $row->id;
                    }
                }
            });

        if (! empty($idsToDelete)) {
            foreach (array_chunk($idsToDelete, 200) as $batch) {
                DB::table('notifications')->whereIn('id', $batch)->delete();
            }
        }
    }
}
