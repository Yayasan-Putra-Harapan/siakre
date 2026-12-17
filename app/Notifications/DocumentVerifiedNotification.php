<?php

namespace App\Notifications;

use App\Enums\DocumentStatus;
use App\Models\AccreditationDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DocumentVerifiedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly AccreditationDocument $document,
        public readonly string $reviewerName,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $isRevision = $this->document->status === DocumentStatus::Revisi;
        $isValid = $this->document->status === DocumentStatus::Valid;
        $feedback = trim((string) ($this->document->admin_notes ?? ''));

        $prediction = $this->document->prediction_id
            ? $this->document->prediction()->with('documents')->first()
            : null;

        if ($prediction !== null) {
            $docs = $prediction->documents;
            $totalCount = $docs->count();
            $validCount = $docs->where('status', DocumentStatus::Valid)->count();
            $revisiCount = $docs->where('status', DocumentStatus::Revisi)->count();
            $menungguCount = $docs->where('status', DocumentStatus::Menunggu)->count();

            $reviewedDocIds = $docs
                ->filter(static fn (AccreditationDocument $d): bool => $d->status !== DocumentStatus::Menunggu || $d->reviewed_at !== null)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();

            $predTitle = $prediction->title ?: ('Simulasi #' . $prediction->id);

            $title = match (true) {
                $revisiCount > 0 => "Hasil Verifikasi {$predTitle}: {$revisiCount} Perlu Revisi",
                $validCount > 0 && $menungguCount === 0 => "Semua Berkas Disetujui (ACC): {$predTitle}",
                $validCount > 0 => "Hasil Verifikasi {$predTitle}: {$validCount} Disetujui (ACC)",
                default => "Pembaruan Verifikasi: {$predTitle}",
            };

            $summaryParts = [];
            if ($validCount > 0) {
                $summaryParts[] = "{$validCount} ACC";
            }
            if ($revisiCount > 0) {
                $summaryParts[] = "{$revisiCount} Perlu Revisi";
            }
            if ($menungguCount > 0) {
                $summaryParts[] = "{$menungguCount} Menunggu";
            }
            $summaryText = implode(', ', $summaryParts);

            if ($revisiCount > 0) {
                $latestNote = $isRevision && $feedback !== ''
                    ? " Catatan pada \"{$this->document->document_title}\": {$feedback}"
                    : '';
                $message = "Admin ({$this->reviewerName}) memeriksa berkas {$predTitle} ({$summaryText}).{$latestNote}";
            } elseif ($validCount > 0 && $menungguCount === 0) {
                $message = "Admin ({$this->reviewerName}) telah menyetujui (ACC) seluruh {$validCount}/{$totalCount} berkas pada {$predTitle}.";
            } else {
                $message = "Admin ({$this->reviewerName}) memeriksa berkas {$predTitle} ({$summaryText}).";
            }

            return [
                'category' => $revisiCount > 0 ? 'document_revision' : ($validCount > 0 ? 'document_valid' : 'document_updated'),
                'is_simulation_summary' => true,
                'title' => $title,
                'message' => $message,
                'document_id' => null,
                'last_reviewed_document_id' => $this->document->id,
                'reviewed_document_ids' => $reviewedDocIds,
                'prediction_id' => $prediction->id,
                'prediction_title' => $predTitle,
                'regulation_component_id' => $this->document->regulation_component_id,
                'status' => $revisiCount > 0 ? DocumentStatus::Revisi->value : $this->document->status->value,
                'status_label' => $revisiCount > 0 ? DocumentStatus::Revisi->label() : $this->document->status->label(),
                'admin_notes' => $feedback,
                'reviewer_name' => $this->reviewerName,
                'action_url' => route('operator.predictions.show', $prediction->id),
            ];
        }

        $codeLabel = $this->document->indicator_code ? "[{$this->document->indicator_code}] " : '';

        $title = match (true) {
            $isRevision => "Revisi Diperlukan: {$codeLabel}{$this->document->document_title}",
            $isValid => "Dokumen Disetujui (ACC): {$codeLabel}{$this->document->document_title}",
            default => "Status Dokumen Diperbarui: {$codeLabel}{$this->document->document_title}",
        };

        $message = $isRevision
            ? "Admin ({$this->reviewerName}) meminta revisi pada dokumen \"{$this->document->document_title}\". Catatan: {$feedback}"
            : ($isValid
                ? "Admin ({$this->reviewerName}) menyetujui (ACC) dokumen \"{$this->document->document_title}\"".($feedback !== '' ? " — {$feedback}" : '.')
                : "Status dokumen \"{$this->document->document_title}\" diperbarui oleh {$this->reviewerName}.");

        return [
            'category' => $isRevision ? 'document_revision' : ($isValid ? 'document_valid' : 'document_updated'),
            'title' => $title,
            'message' => $message,
            'document_id' => $this->document->id,
            'document_title' => $this->document->document_title,
            'indicator_code' => $this->document->indicator_code,
            'prediction_id' => null,
            'regulation_component_id' => $this->document->regulation_component_id,
            'status' => $this->document->status->value,
            'status_label' => $this->document->status->label(),
            'admin_notes' => $feedback,
            'reviewer_name' => $this->reviewerName,
            'action_url' => route('operator.dashboard'),
        ];
    }
}

