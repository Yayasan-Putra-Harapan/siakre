<?php

namespace App\Notifications;

use App\Models\AccreditationPrediction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PredictionSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly AccreditationPrediction $prediction,
        public readonly User $operator,
        public readonly int $documentsCount,
        public readonly bool $isResubmission = false,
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
        $schoolName = $this->operator->school_name ?: ($this->operator->jenjang?->label().' Putra Harapan');
        $jenjangLabel = $this->operator->jenjang?->label() ?? '-';

        $title = $this->isResubmission
            ? "Perbaikan Berkas Prediksi — {$schoolName}"
            : "Upload Dokumen Prediksi Baru — {$schoolName}";

        $message = $this->isResubmission
            ? "Operator {$this->operator->name} memperbarui {$this->documentsCount} berkas & jawaban pada riwayat {$this->prediction->title} ({$schoolName}) menggunakan pedoman {$this->prediction->regulation_title_snapshot}."
            : "Operator {$this->operator->name} telah mengupload {$this->documentsCount} berkas persiapan akreditasi beserta jawaban evaluasi milik {$schoolName} ({$jenjangLabel}).";

        return [
            'category' => $this->isResubmission ? 'prediction_resubmitted' : 'prediction_submitted',
            'title' => $title,
            'message' => $message,
            'prediction_id' => $this->prediction->id,
            'prediction_title' => $this->prediction->title,
            'operator_id' => $this->operator->id,
            'operator_name' => $this->operator->name,
            'school_name' => $schoolName,
            'jenjang_label' => $jenjangLabel,
            'regulation_title' => $this->prediction->regulation_title_snapshot,
            'documents_count' => $this->documentsCount,
            'action_url' => route('admin.monitoring.index', [
                'prediction_id' => $this->prediction->id,
                'operator_id' => $this->operator->id,
            ]),
        ];
    }
}

