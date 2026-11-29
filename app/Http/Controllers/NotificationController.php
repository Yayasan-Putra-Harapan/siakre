<?php

namespace App\Http\Controllers;

use App\Models\AccreditationDocument;
use App\Models\AccreditationPrediction;
use App\Models\User;
use App\Services\NotificationSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Mark a single notification as read and safely redirect to its verified target without 404 errors.
     */
    public function open(Request $request, string $id): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $notification = $user->notifications()->where('id', $id)->first();

        if (! $notification) {
            return $this->redirectMissingTarget($user, 'Notifikasi sudah tidak tersedia atau telah dibersihkan.');
        }

        $data = is_array($notification->data) ? $notification->data : [];

        // 1. Direct Document target (e.g. DocumentVerifiedNotification)
        if (! empty($data['document_id'])) {
            $document = AccreditationDocument::with('prediction')->find((int) $data['document_id']);

            if (! $document) {
                $notification->delete();

                return $this->redirectMissingTarget(
                    $user,
                    'Berkas dokumen pada notifikasi ini sudah dihapus, sehingga notifikasi disinkronkan secara otomatis.'
                );
            }

            if ($document->prediction_id && ! $document->prediction) {
                $notification->delete();

                return $this->redirectMissingTarget(
                    $user,
                    'Riwayat simulasi terkait berkas ini sudah dihapus, sehingga notifikasi disinkronkan secara otomatis.'
                );
            }

            $notification->markAsRead();

            if ($user->isAdmin()) {
                if (! $document->is_for_prediction && ! $document->prediction_id) {
                    $notification->delete();

                    return $this->redirectMissingTarget($user, 'Dokumen tersebut tidak lagi terdaftar dalam pemantauan Admin.');
                }

                if ($document->prediction_id && $document->prediction) {
                    return redirect()->route('admin.monitoring.prediction.show', [
                        'prediction' => $document->prediction_id,
                        'highlight' => $document->id,
                    ]);
                }

                return redirect()->route('admin.monitoring.show', $document);
            }

            if (! $document->isAccessibleBy($user)) {
                $notification->delete();

                return $this->redirectMissingTarget($user, 'Berkas dokumen tidak tersedia untuk unit sekolah Anda saat ini.');
            }

            if ($document->prediction_id) {
                return redirect()->route('operator.predictions.show', $document->prediction_id);
            }

            return redirect()->route('operator.dashboard');
        }

        // 2. Direct Prediction target (e.g. PredictionSubmittedNotification)
        if (! empty($data['prediction_id'])) {
            $prediction = AccreditationPrediction::withCount('documents')->find((int) $data['prediction_id']);

            if (! $prediction) {
                $notification->delete();

                return $this->redirectMissingTarget(
                    $user,
                    'Riwayat simulasi pada notifikasi ini sudah dihapus, sehingga notifikasi disinkronkan secara otomatis.'
                );
            }

            if ($user->isAdmin()) {
                $isSubmitted = $prediction->submitted_to_admin_at !== null
                    || in_array($prediction->admin_sync_status, ['submitted', 'all_valid', 'has_revision'], true)
                    || (int) $prediction->documents_count > 0;

                if (! $isSubmitted) {
                    $notification->delete();

                    return $this->redirectMissingTarget($user, 'Simulasi tersebut belum memiliki berkas aktif untuk ditinjau Admin.');
                }

                $notification->markAsRead();

                return redirect()->route('admin.monitoring.prediction.show', $prediction->id);
            }

            if (! $prediction->isAccessibleBy($user)) {
                $notification->delete();

                return $this->redirectMissingTarget($user, 'Simulasi tidak tersedia untuk unit sekolah Anda saat ini.');
            }

            $notification->markAsRead();

            return redirect()->route('operator.predictions.show', $prediction->id);
        }

        // 3. Fallback to action_url if provided
        $notification->markAsRead();
        $targetUrl = $data['action_url'] ?? null;

        return $targetUrl ? redirect()->to($targetUrl) : $this->redirectMissingTarget($user);
    }

    /**
     * Mark all active notifications for the authenticated user as read.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        NotificationSyncService::syncForUser($request->user());
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai telah dibaca.');
    }

    private function redirectMissingTarget(User $user, ?string $message = null): RedirectResponse
    {
        $route = $user->isAdmin()
            ? 'admin.monitoring.index'
            : 'operator.predictions.history';

        $redirect = redirect()->route($route);

        return $message ? $redirect->with('info', $message) : $redirect;
    }
}
