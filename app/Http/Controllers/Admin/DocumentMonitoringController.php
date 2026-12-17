<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentStatus;
use App\Enums\Jenjang;
use App\Http\Controllers\Controller;
use App\Models\AccreditationDocument;
use App\Models\AccreditationPrediction;
use App\Models\AccreditationPredictionAnswer;
use App\Models\AssessmentRegulation;
use App\Models\OperatorAssignment;
use App\Models\User;
use App\Notifications\DocumentVerifiedNotification;
use App\Services\FilePreviewService;
use App\Services\NotificationSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentMonitoringController extends Controller
{
    /**
     * Monitor documents uploaded by operators strictly for accreditation prediction calculation.
     * Groups submissions per Date and ID for clean editorial tracking.
     */
    public function index(Request $request): View
    {
        // 1. Predictions / Submissions Query (Primary View by Date and ID, strictly submitted ones)
        $predictionQuery = AccreditationPrediction::query()
            ->submittedToAdmin()
            ->with(['operator', 'schoolUnit', 'regulation', 'documents'])
            ->withCount('documents');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $predictionQuery->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('regulation_title_snapshot', 'like', "%{$search}%")
                    ->orWhereHas('operator', function ($opQuery) use ($search): void {
                        $opQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('school_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('documents', function ($docQuery) use ($search): void {
                        $docQuery->where('document_title', 'like', "%{$search}%")
                            ->orWhere('indicator_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('jenjang') && $request->string('jenjang')->value() !== 'semua') {
            $predictionQuery->where('jenjang', $request->string('jenjang')->value());
        }

        if ($request->filled('operator_id') && $request->integer('operator_id') > 0) {
            $predictionQuery->where('user_id', $request->integer('operator_id'));
        }

        if ($request->filled('prediction_id') && $request->integer('prediction_id') > 0) {
            $predictionQuery->where('id', $request->integer('prediction_id'));
        }

        if ($request->filled('status') && $request->string('status')->value() !== 'semua') {
            $statusVal = $request->string('status')->value();
            if ($statusVal === 'menunggu') {
                $predictionQuery->where(function ($q): void {
                    $q->where('admin_sync_status', 'submitted')
                        ->orWhereHas('documents', fn ($d) => $d->where('status', DocumentStatus::Menunggu));
                });
            } elseif ($statusVal === 'revisi') {
                $predictionQuery->where(function ($q): void {
                    $q->where('admin_sync_status', 'has_revision')
                        ->orWhereHas('documents', fn ($d) => $d->where('status', DocumentStatus::Revisi));
                });
            } elseif ($statusVal === 'valid') {
                $predictionQuery->where('admin_sync_status', 'all_valid');
            }
        }

        // Strictly order by newest submission date (Terbaru -> Terlama)
        $predictions = $predictionQuery
            ->orderByRaw('COALESCE(submitted_to_admin_at, created_at) DESC')
            ->paginate(10)
            ->withQueryString();

        // 2. Flat Documents Query (For individual file detail tab)
        $docQuery = AccreditationDocument::forPrediction()
            ->with(['operator', 'regulation', 'prediction']);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $docQuery->where(function ($q) use ($search): void {
                $q->where('document_title', 'like', "%{$search}%")
                    ->orWhere('indicator_code', 'like', "%{$search}%")
                    ->orWhere('standard_component', 'like', "%{$search}%")
                    ->orWhereHas('operator', function ($opQuery) use ($search): void {
                        $opQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('school_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('jenjang') && $request->string('jenjang')->value() !== 'semua') {
            $docQuery->where('jenjang', $request->string('jenjang')->value());
        }

        if ($request->filled('operator_id') && $request->integer('operator_id') > 0) {
            $docQuery->where('user_id', $request->integer('operator_id'));
        }

        if ($request->filled('prediction_id') && $request->integer('prediction_id') > 0) {
            $docQuery->where('prediction_id', $request->integer('prediction_id'));
        }

        if ($request->filled('status') && $request->string('status')->value() !== 'semua') {
            $docQuery->where('status', $request->string('status')->value());
        }

        $documents = $docQuery->latest()->paginate(12)->withQueryString();

        $activePrediction = null;
        if ($request->filled('prediction_id') && $request->integer('prediction_id') > 0) {
            $activePrediction = AccreditationPrediction::with('operator')->find($request->integer('prediction_id'));
        }

        // Count per jenjang for monitoring tabs/pills (submitted predictions only)
        $jenjangCounts = [];
        foreach (Jenjang::cases() as $jenjang) {
            $jenjangCounts[$jenjang->value] = AccreditationPrediction::submittedToAdmin()->where('jenjang', $jenjang->value)->count();
        }

        $statusCounts = [
            'total' => AccreditationDocument::forPrediction()->count(),
            'total_predictions' => AccreditationPrediction::submittedToAdmin()->count(),
            'menunggu' => AccreditationDocument::forPrediction()->where('status', DocumentStatus::Menunggu)->count(),
            'valid' => AccreditationDocument::forPrediction()->where('status', DocumentStatus::Valid)->count(),
            'revisi' => AccreditationDocument::forPrediction()->where('status', DocumentStatus::Revisi)->count(),
        ];

        $operators = User::operators()
            ->orderedByJenjang()
            ->get();

        return view('admin.monitoring.index', [
            'predictions' => $predictions,
            'documents' => $documents,
            'jenjangOptions' => Jenjang::cases(),
            'statusOptions' => DocumentStatus::cases(),
            'jenjangCounts' => $jenjangCounts,
            'statusCounts' => $statusCounts,
            'operators' => $operators,
            'activePrediction' => $activePrediction,
        ]);
    }

    /**
     * Show comprehensive review page for a specific school prediction submission.
     * Categorized by basic BAN-PDM components, displaying attached documents & self-assessment answers.
     */
    public function showPrediction(Request $request, AccreditationPrediction $prediction): View
    {
        $request->user()?->markAdminWorkflowStep4IfReady();

        $data = $this->preparePredictionReviewData($prediction);
        $data['highlightDocumentId'] = $request->integer('highlight_document') ?: $request->integer('highlight');

        return view('admin.monitoring.prediction-show', $data);
    }

    /**
     * Render printable A4 PDF report for Admin containing school self-assessment answers, scores, document status, and notes.
     */
    public function reportPrediction(Request $request, AccreditationPrediction $prediction): View
    {
        $request->user()?->markAdminWorkflowStep4IfReady();

        $data = $this->preparePredictionReviewData($prediction);
        $data['autoPrint'] = $request->boolean('autoprint');
        $data['printedBy'] = $request->user()?->name ?? 'Administrator Yayasan';

        return view('admin.monitoring.prediction-report', $data);
    }

    /**
     * Load shared prediction review payload for detail inspection and PDF report rendering.
     *
     * @return array<string, mixed>
     */
    private function preparePredictionReviewData(AccreditationPrediction $prediction): array
    {
        abort_unless(
            $prediction->submitted_to_admin_at !== null
            || in_array($prediction->admin_sync_status, ['submitted', 'all_valid', 'has_revision'], true)
            || ($prediction->status !== 'draft' && $prediction->documents()->exists())
            || $prediction->documents()->exists(),
            404,
            'Sesi prediksi ini masih berstatus draf pada operator dan belum dikirimkan ke Admin.'
        );

        $prediction->load([
            'operator',
            'schoolUnit',
            'regulation.components.criteria.questions',
            'documents.operator',
            'documents.component',
            'documents.criterion',
            'answers.criterion',
            'answers.question',
        ]);

        $regulation = $prediction->regulation;
        $components = $regulation?->components->sortBy('sort_order')->values() ?? collect();

        // If regulation relation is null, lookup active/latest regulation for this jenjang
        if ($components->isEmpty() && $prediction->jenjang) {
            $scope = $prediction->jenjang->regulationScope();
            $fallbackReg = AssessmentRegulation::where('jenjang', $scope->value)
                ->orWhere('jenjang', 'all')
                ->latest()
                ->first();

            if ($fallbackReg) {
                $fallbackReg->load(['components.criteria.questions']);
                $components = $fallbackReg->components->sortBy('sort_order')->values();
            }
        }

        // If still empty (e.g. standalone test data), gather distinct components from uploaded documents
        if ($components->isEmpty()) {
            $distinctCompNames = $prediction->documents->pluck('standard_component')->filter()->unique();
            $components = $distinctCompNames->map(function ($compName, $idx) {
                return (object) [
                    'id' => $idx + 1,
                    'name' => $compName,
                    'sort_order' => $idx + 1,
                    'criteria' => collect(),
                ];
            });
        }

        $documentsByComponentId = $prediction->documents->groupBy('regulation_component_id');
        $documentsByComponentName = $prediction->documents->groupBy('standard_component');
        $answersByComponentId = $prediction->answers->groupBy('regulation_component_id');

        $statusCounts = [
            'total' => $prediction->documents->count(),
            'menunggu' => $prediction->documents->where('status', DocumentStatus::Menunggu)->count(),
            'valid' => $prediction->documents->where('status', DocumentStatus::Valid)->count(),
            'revisi' => $prediction->documents->where('status', DocumentStatus::Revisi)->count(),
        ];

        return [
            'prediction' => $prediction,
            'regulation' => $regulation,
            'components' => $components,
            'documentsByComponentId' => $documentsByComponentId,
            'documentsByComponentName' => $documentsByComponentName,
            'answersByComponentId' => $answersByComponentId,
            'statusCounts' => $statusCounts,
            'statusOptions' => DocumentStatus::cases(),
        ];
    }

    /**
     * Redirect legacy single-document monitoring URLs directly to the unified prediction review page.
     */
    public function show(AccreditationDocument $document): RedirectResponse
    {
        abort_unless($document->is_for_prediction, 404);

        if ($document->prediction_id) {
            return redirect()->route('admin.monitoring.prediction.show', [
                'prediction' => $document->prediction_id,
                'highlight_document' => $document->id,
            ]);
        }

        return redirect()->route('admin.monitoring.index');
    }

    /**
     * Update monitoring status and notes for a prediction document.
     */
    public function updateStatus(Request $request, AccreditationDocument $document): RedirectResponse
    {
        abort_unless($document->is_for_prediction, 404);

        $validated = $request->validate([
            'status' => ['required', new Enum(DocumentStatus::class)],
            'admin_notes' => ['required_if:status,revisi', 'nullable', 'string', 'max:2000'],
        ], [
            'status.required' => 'Status pemantauan wajib dipilih.',
            'admin_notes.required_if' => 'Catatan feedback revisi wajib diisi agar operator mengetahui bagian yang perlu diperbaiki.',
        ]);

        $document->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $document->refresh();
        $document->prediction?->syncAdminVerificationStatus();

        // Notify the unit's currently active SISPENA operator(s) so handover transitions receive revision alerts
        $recipients = collect();
        if ($document->school_unit_id) {
            $recipients = OperatorAssignment::where('school_unit_id', $document->school_unit_id)
                ->where('is_active', true)
                ->with('user')
                ->get()
                ->pluck('user')
                ->filter(static fn ($u): bool => $u instanceof User && $u->is_active);
        }

        if ($recipients->isEmpty() && $document->operator) {
            $recipients = collect([$document->operator]);
        }

        foreach ($recipients->unique('id') as $recipient) {
            if ($document->prediction_id) {
                NotificationSyncService::pruneRecipientSimulationVerification($recipient, (int) $document->prediction_id);
            }

            $recipient->notify(new DocumentVerifiedNotification(
                $document,
                $request->user()->name
            ));
        }

        $redirectTarget = $document->prediction_id
            ? route('admin.monitoring.prediction.show', $document->prediction_id)
            : route('admin.monitoring.index');

        return redirect($redirectTarget)
            ->with('reviewed_document_id', $document->id)
            ->with('success', 'Status pemantauan dokumen "'.$document->document_title.'" berhasil diperbarui dan ringkasan notifikasi simulasi diperbarui.');
    }

    /**
     * Download the monitored document file.
     */
    public function download(AccreditationDocument $document): StreamedResponse
    {
        abort_unless($document->is_for_prediction, 404);

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File dokumen tidak ditemukan di penyimpanan.');
        }

        return Storage::disk('local')->download($document->file_path, $document->file_name);
    }

    /**
     * Preview the monitored document inline in browser or return structured preview JSON.
     */
    public function preview(Request $request, AccreditationDocument $document, FilePreviewService $previewService): BinaryFileResponse|JsonResponse
    {
        abort_unless($document->is_for_prediction, 404);

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File dokumen tidak ditemukan di penyimpanan.');
        }

        return $previewService->buildResponse(
            $request,
            Storage::disk('local')->path($document->file_path),
            $document->file_name,
            $document->file_extension
        );
    }
}
