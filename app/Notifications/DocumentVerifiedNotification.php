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
        $codeLabel = $this->document->indicator_code ? "[{$this->document->indicator_code}] " : '';

        $title = match (true) {
            $isRevision => "Revisi Diperlukan: {$codeLabel}{$this->document->document_title}",
            $isValid => "Dokumen Disetujui (ACC): {$codeLabel}{$this->document->document_title}",
            default => "Status Dokumen Diperbarui: {$codeLabel}{$this->document->document_title}",
        };

        $feedback = trim((string) ($this->document->admin_notes ?? ''));
        $message = $isRevision
            ? "Admin ({$this->reviewerName}) meminta revisi pada dokumen \"{$this->document->document_title}\". Catatan: {$feedback}"
            : ($isValid
                ? "Admin ({$this->reviewerName}) menyetujui (ACC) dokumen \"{$this->document->document_title}\"".($feedback !== '' ? " — {$feedback}" : '.')
                : "Status dokumen \"{$this->document->document_title}\" diperbarui oleh {$this->reviewerName}.");

        $actionUrl = $this->document->prediction_id
            ? route('operator.predictions.show', $this->document->prediction_id)
            : route('operator.dashboard');

        return [
            'category' => $isRevision ? 'document_revision' : ($isValid ? 'document_valid' : 'document_updated'),
            'title' => $title,
            'message' => $message,
            'document_id' => $this->document->id,
            'document_title' => $this->document->document_title,
            'indicator_code' => $this->document->indicator_code,
            'prediction_id' => $this->document->prediction_id,
            'regulation_component_id' => $this->document->regulation_component_id,
            'status' => $this->document->status->value,
            'status_label' => $this->document->status->label(),
            'admin_notes' => $feedback,
            'reviewer_name' => $this->reviewerName,
            'action_url' => $actionUrl,
        ];
    }
}

