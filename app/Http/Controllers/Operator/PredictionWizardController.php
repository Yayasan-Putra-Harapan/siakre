<?php

namespace App\Http\Controllers\Operator;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Operator\Concerns\ResolvesOperatorViews;
use App\Jobs\SyncPredictionSubmissionToAdminJob;
use App\Models\AccreditationDocument;
use App\Models\AccreditationPrediction;
use App\Models\AccreditationPredictionAnswer;
use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use App\Models\AssessmentRegulation;
use App\Models\RegulationComponent;
use App\Models\User;
use App\Services\FilePreviewService;
use App\Services\MasterDataSyncService;
use App\Services\NotificationSyncService;
use App\Services\SawCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PredictionWizardController extends Controller
{
    use ResolvesOperatorViews;

    public function __construct(
        private readonly SawCalculationService $sawService,
        private readonly MasterDataSyncService $syncService
    ) {}

    /**
     * Entry page for Guided BAN-PDM Prediction Wizard.
     */
    public function index(Request $request): View
    {
        $operator = $request->user();
        $unit = $operator->resolvedSchoolUnit();
        $unitId = $unit?->id;
        $jenjang = $unit?->jenjang ?? $operator->jenjang;

        $activeRegulation = $jenjang
            ? AssessmentRegulation::activeForJenjang($jenjang)
            : null;

        if ($activeRegulation) {
            $activeRegulation->load(['components.criteria.questions']);
        }

        $predictions = AccreditationPrediction::forSchoolUnit($unitId, $operator->id)
            ->active()
            ->latest('updated_at')
            ->get();

        return view($this->resolveOperatorView($operator, 'predictions.index'), [
            'operator' => $operator,
            'activeRegulation' => $activeRegulation,
            'draftPredictions' => $predictions->where('status', 'draft')->values(),
            'completedPredictions' => $predictions->where('status', 'calculated')->values(),
            'defaultAcademicYear' => $this->syncService->resolveActiveAcademicYear($request->session()->get('mdm_token')),
        ]);
    }

    /**
     * Initialize a new Prediction session bound strictly to the active BAN-PDM regulation.
     */
    public function start(Request $request): RedirectResponse
    {
        $operator = $request->user();
        $unit = $operator->resolvedSchoolUnit();
        $unitId = $unit?->id;
        $jenjang = $unit?->jenjang ?? $operator->jenjang;

        $activeRegulation = $jenjang
            ? AssessmentRegulation::activeForJenjang($jenjang)
            : null;

        if (! $activeRegulation || ! $activeRegulation->hasCompleteStructure()) {
            return back()->with('error', 'Pedoman penilaian BAN-PDM aktif untuk jenjang Anda belum disahkan atau strukturnya belum lengkap. Silakan hubungi Administrator Yayasan.');
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'academic_year' => ['nullable', 'string', 'max:20'],
        ]);

        // Automatically clean up any unfinished unsubmitted drafts tied to old/superseded regulations
        $this->purgeOutdatedDraftsForUnit($unitId, $operator->id, $activeRegulation);

        $seq = AccreditationPrediction::forSchoolUnit($unitId, $operator->id)->count() + 1;
        $defaultTitle = 'Simulasi Prediksi '.($unit?->displayCode() ?: $jenjang->label()).' #'.$seq;
        $defaultYear = $this->syncService->resolveActiveAcademicYear($request->session()->get('mdm_token'));

        $activeRegulation->loadMissing('components.criteria.questions');
        $sortedComponents = $activeRegulation->components->sortBy('sort_order')->values();
        $firstOrder = $this->firstEvaluatedComponentOrder($sortedComponents);

        $prediction = AccreditationPrediction::create([
            'user_id' => $operator->id,
            'school_unit_id' => $unitId,
            'regulation_id' => $activeRegulation->id,
            'regulation_title_snapshot' => $activeRegulation->title,
            'regulation_number_snapshot' => $activeRegulation->regulation_number,
            'regulation_year_snapshot' => $activeRegulation->year,
            'jenjang' => $jenjang->value,
            'academic_year' => trim((string) ($validated['academic_year'] ?? '')) ?: $defaultYear,
            'title' => trim((string) ($validated['title'] ?? '')) ?: $defaultTitle,
            'current_step' => 'documents',
            'current_component_order' => $firstOrder,
            'status' => 'draft',
            'admin_sync_status' => 'pending',
        ]);

        return redirect()
            ->route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $firstOrder])
            ->with('success', 'Sesi prediksi dimulai! Silakan lengkapi dokumen syarat mulai dari Komponen '.$firstOrder.' secara berurutan.');
    }

    /**
     * Guided Document Upload / Selection from Private Drive at Component Level (supports multiple files).
     */
    public function documentsStep(Request $request, AccreditationPrediction $prediction): View|RedirectResponse
    {
        $operator = $request->user();
        $this->ensurePredictionOwner($prediction, $operator);
        if ($outdatedRedirect = $this->guardOutdatedDraft($prediction)) {
            return $outdatedRedirect;
        }
        $unitId = $prediction->school_unit_id ?? $operator->activeUnitId();

        $regulation = $this->resolvePredictionRegulation($prediction);
        if (! $regulation) {
            return redirect()->route('operator.predictions.history')
                ->with('error', 'Pedoman BAN-PDM untuk sesi ini tidak lagi tersedia.');
        }

        $components = $regulation->components->sortBy('sort_order')->values();
        $totalComponents = $components->count();
        $requestedOrder = max(1, min($totalComponents, $request->integer('component', $prediction->current_component_order ?: 1)));
        $firstIncomplete = $this->resolveFirstIncompleteStep($prediction, $regulation);

        // Enforce interleaved sequential progression: K1 Docs -> K1 Questions -> K2 Docs -> K2 Questions ...
        if ($prediction->status === 'draft' && $firstIncomplete !== null) {
            $firstRank = $this->stepRank($firstIncomplete['order'], $firstIncomplete['step']);
            if ($this->stepRank($requestedOrder, 'documents') > $firstRank) {
                $targetRoute = $firstIncomplete['step'] === 'documents'
                    ? 'operator.predictions.documents'
                    : 'operator.predictions.questions';
                $stepLabel = $firstIncomplete['step'] === 'documents'
                    ? 'upload dokumen Komponen '.$firstIncomplete['order']
                    : 'pertanyaan evaluasi Komponen '.$firstIncomplete['order'];

                return redirect()
                    ->route($targetRoute, ['prediction' => $prediction, 'component' => $firstIncomplete['order']])
                    ->with('error', 'Harap selesaikan '.$stepLabel.' terlebih dahulu sebelum berpindah ke Komponen '.$requestedOrder.'.');
            }
        }

        /** @var RegulationComponent $activeComponent */
        $activeComponent = $components->get($requestedOrder - 1) ?? $components->first();

        if ($activeComponent->criteria->isEmpty()) {
            if ($prediction->status === 'calculated' || $firstIncomplete === null) {
                if ($prediction->status === 'draft' && $firstIncomplete === null) {
                    $this->finalizeAndCalculate($prediction, $regulation, false);
                }

                return redirect()->route('operator.predictions.show', $prediction);
            }

            $targetRoute = $firstIncomplete['step'] === 'documents'
                ? 'operator.predictions.documents'
                : 'operator.predictions.questions';

            return redirect()->route($targetRoute, ['prediction' => $prediction, 'component' => $firstIncomplete['order']]);
        }

        $allDocs = $prediction->documents()->latest()->get();
        $componentDocuments = $allDocs->where('regulation_component_id', $activeComponent->id)->values();
        $documentsByComponent = $allDocs->groupBy('regulation_component_id');
        $answeredQuestionIds = $prediction->answers()->pluck('regulation_question_id')->all();
        $archiveFiles = ArchiveFile::forSchoolUnit($unitId, $operator->id)->with('folder')->latest()->get();
        $attachedArchiveIds = $componentDocuments->pluck('archive_file_id')->filter()->map(static fn ($id): int => (int) $id)->all();
        $driveTree = $this->buildDriveTree($unitId, $operator->id, $archiveFiles, $attachedArchiveIds);

        return view($this->resolveOperatorView($operator, 'predictions.documents'), [
            'operator' => $operator,
            'prediction' => $prediction,
            'regulation' => $regulation,
            'components' => $components,
            'activeComponent' => $activeComponent,
            'componentOrder' => $requestedOrder,
            'nextComponentOrder' => $this->nextEvaluatedComponentOrder($components, $requestedOrder),
            'totalComponents' => $totalComponents,
            'componentDocuments' => $componentDocuments,
            'documentsByComponent' => $documentsByComponent,
            'answeredQuestionIds' => $answeredQuestionIds,
            'archiveFiles' => $archiveFiles,
            'driveTree' => $driveTree,
            'firstIncomplete' => $firstIncomplete,
        ]);
    }

    /**
     * Attach one or many supporting files to the active Component (from device or Private Archive Drive),
     * then continue to the Question step for that same Component.
     */
    public function saveComponentDocuments(Request $request, AccreditationPrediction $prediction): RedirectResponse
    {
        $operator = $request->user();
        $this->ensurePredictionOwner($prediction, $operator);
        if ($outdatedRedirect = $this->guardOutdatedDraft($prediction)) {
            return $outdatedRedirect;
        }

        $regulation = $this->resolvePredictionRegulation($prediction);
        if (! $regulation) {
            return redirect()->route('operator.predictions.history')
                ->with('error', 'Pedoman BAN-PDM untuk sesi ini tidak tersedia.');
        }

        $components = $regulation->components->sortBy('sort_order')->values();
        $totalComponents = $components->count();
        $componentOrder = max(1, min($totalComponents, $request->integer('component_order', 1)));
        $firstIncomplete = $this->resolveFirstIncompleteStep($prediction, $regulation);

        if ($prediction->status === 'draft' && $firstIncomplete !== null) {
            if ($this->stepRank($componentOrder, 'documents') > $this->stepRank($firstIncomplete['order'], $firstIncomplete['step'])) {
                $targetRoute = $firstIncomplete['step'] === 'documents'
                    ? 'operator.predictions.documents'
                    : 'operator.predictions.questions';

                return redirect()
                    ->route($targetRoute, ['prediction' => $prediction, 'component' => $firstIncomplete['order']])
                    ->with('error', 'Wajib menyelesaikan tahapan komponen secara berurutan mulai dari Komponen '.$firstIncomplete['order'].'.');
            }
        }

        $request->validate([
            'component_order' => ['required', 'integer', 'min:1', 'max:'.$totalComponents],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,txt', 'max:20480'],
            'archive_ids' => ['nullable', 'array'],
            'archive_ids.*' => ['integer'],
            'archive_folder_ids' => ['nullable', 'array'],
            'archive_folder_ids.*' => ['integer'],
            'document_title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'after_action' => ['nullable', 'string', 'in:stay,next,recalculate'],
        ], [
            'files.*.mimes' => 'Format dokumen bukti harus PDF, Office (DOC/X, XLS/X, PPT/X), Gambar (JPG/PNG), atau TXT.',
            'files.*.max' => 'Ukuran setiap dokumen maksimal 20 MB.',
        ]);

        /** @var RegulationComponent $activeComponent */
        $activeComponent = $components->get($componentOrder - 1);
        $wasCalculated = $prediction->status === 'calculated';

        if ($activeComponent->criteria->isEmpty()) {
            $incomplete = $this->resolveFirstIncompleteStep($prediction, $regulation);
            if ($wasCalculated || $incomplete === null) {
                if (! $wasCalculated && $incomplete === null) {
                    $this->finalizeAndCalculate($prediction, $regulation, false);
                }

                return redirect()->route('operator.predictions.show', $prediction);
            }

            $targetRoute = $incomplete['step'] === 'documents'
                ? 'operator.predictions.documents'
                : 'operator.predictions.questions';

            return redirect()->route($targetRoute, ['prediction' => $prediction, 'component' => $incomplete['order']]);
        }

        $uploadedFiles = $request->file('files', []) ?: [];
        $archiveIds = array_values(array_unique(array_filter(array_map('intval', $request->input('archive_ids', [])))));
        $archiveFolderIds = array_values(array_unique(array_filter(array_map('intval', $request->input('archive_folder_ids', [])))));

        if ($archiveFolderIds !== []) {
            $unitIdForFolders = $prediction->school_unit_id ?? $operator->activeUnitId();
            $folderFileIds = $this->resolveArchiveFileIdsFromFolders($archiveFolderIds, $operator, $unitIdForFolders);
            $archiveIds = array_values(array_unique(array_merge($archiveIds, $folderFileIds)));
        }

        $customTitle = trim((string) $request->input('document_title', ''));
        $customDesc = trim((string) $request->input('description', ''));
        $hasDocumentChange = false;

        DB::transaction(function () use ($prediction, $regulation, $activeComponent, $operator, $wasCalculated, $uploadedFiles, $archiveIds, $customTitle, $customDesc, &$hasDocumentChange): void {
            $unit = $operator->resolvedSchoolUnit();
            $unitId = $prediction->school_unit_id ?? $unit?->id;
            $jenjangSlug = ($unit?->jenjang ?? $operator->jenjang)->value;
            $singleBatchItem = (count($uploadedFiles) + count($archiveIds)) === 1;

            foreach ($uploadedFiles as $uploadedFile) {
                if (! $uploadedFile) {
                    continue;
                }

                $hasDocumentChange = true;
                $filePath = $uploadedFile->store("documents/{$jenjangSlug}", 'local');
                $origName = $uploadedFile->getClientOriginalName();
                $baseTitle = pathinfo($origName, PATHINFO_FILENAME) ?: $origName;
                $resolvedTitle = $customTitle !== ''
                    ? ($singleBatchItem ? $customTitle : $customTitle.' - '.$baseTitle)
                    : $baseTitle;

                AccreditationDocument::create([
                    'user_id' => $operator->id,
                    'school_unit_id' => $unitId,
                    'regulation_id' => $regulation->id,
                    'prediction_id' => $prediction->id,
                    'regulation_component_id' => $activeComponent->id,
                    'regulation_criterion_id' => null,
                    'archive_file_id' => null,
                    'source_type' => 'upload',
                    'jenjang' => $jenjangSlug,
                    'standard_component' => $activeComponent->name,
                    'indicator_code' => $activeComponent->code,
                    'document_title' => Str::limit($resolvedTitle, 250, ''),
                    'description' => $customDesc !== '' ? $customDesc : ('Dokumen bukti komponen '.$activeComponent->code.' — '.$activeComponent->name),
                    'file_path' => $filePath,
                    'file_name' => $origName,
                    'file_extension' => strtolower($uploadedFile->getClientOriginalExtension()),
                    'file_size' => $uploadedFile->getSize(),
                    'is_for_prediction' => $wasCalculated,
                    'status' => DocumentStatus::Menunggu,
                    'academic_year' => $prediction->academic_year,
                ]);
            }

            foreach ($archiveIds as $archiveId) {
                $archiveFile = ArchiveFile::findOrFail($archiveId);
                abort_unless($archiveFile->isAccessibleBy($operator), 403);

                $alreadyAttached = AccreditationDocument::where('prediction_id', $prediction->id)
                    ->where('regulation_component_id', $activeComponent->id)
                    ->where('archive_file_id', $archiveFile->id)
                    ->exists();

                if ($alreadyAttached) {
                    continue;
                }

                if (! Storage::disk('local')->exists($archiveFile->file_path)) {
                    abort(422, "File arsip \"{$archiveFile->title}\" tidak ditemukan di penyimpanan.");
                }

                $hasDocumentChange = true;
                $targetFileName = Str::uuid().'_'.basename($archiveFile->file_path);
                $filePath = "documents/{$jenjangSlug}/{$targetFileName}";
                Storage::disk('local')->copy($archiveFile->file_path, $filePath);

                AccreditationDocument::create([
                    'user_id' => $operator->id,
                    'school_unit_id' => $unitId,
                    'regulation_id' => $regulation->id,
                    'prediction_id' => $prediction->id,
                    'regulation_component_id' => $activeComponent->id,
                    'regulation_criterion_id' => null,
                    'archive_file_id' => $archiveFile->id,
                    'source_type' => 'archive',
                    'jenjang' => $jenjangSlug,
                    'standard_component' => $activeComponent->name,
                    'indicator_code' => $activeComponent->code,
                    'document_title' => Str::limit($archiveFile->title ?: pathinfo($archiveFile->file_name, PATHINFO_FILENAME), 250, ''),
                    'description' => $customDesc !== '' ? $customDesc : ('Dipilih dari Drive Arsip untuk komponen '.$activeComponent->code.' — '.$activeComponent->name),
                    'file_path' => $filePath,
                    'file_name' => $archiveFile->file_name,
                    'file_extension' => $archiveFile->file_extension,
                    'file_size' => $archiveFile->file_size,
                    'is_for_prediction' => $wasCalculated,
                    'status' => DocumentStatus::Menunggu,
                    'academic_year' => $prediction->academic_year,
                ]);
            }
        });

        $componentDocsCount = $prediction->documents()
            ->where('regulation_component_id', $activeComponent->id)
            ->count();

        if ($componentDocsCount === 0) {
            return back()->with('error', 'Unggah minimal 1 berkas dokumen (atau pilih dari Drive Arsip) untuk Komponen '.$componentOrder.' sebelum melanjutkan ke pertanyaan kriteria.');
        }

        if ($wasCalculated && $hasDocumentChange) {
            $prediction->syncAdminVerificationStatus();
            SyncPredictionSubmissionToAdminJob::dispatchAfterResponse($prediction->id, true);
        }

        $afterAction = (string) $request->input('after_action', 'next');

        if ($afterAction === 'stay') {
            return redirect()
                ->route('operator.predictions.history')
                ->with('success', 'Berkas berhasil disimpan pada Komponen '.$componentOrder.' (total '.$componentDocsCount.' berkas terpasang).');
        }

        // Direct recalculation when operator is repairing documents inside History (Riwayat)
        if ($wasCalculated && $afterAction === 'recalculate') {
            $incomplete = $this->resolveFirstIncompleteStep($prediction, $regulation);
            if ($incomplete === null) {
                $repairedTarget = $this->clearRevisionNotesForComponent($prediction, $activeComponent, $componentOrder);
                $this->finalizeAndCalculate($prediction, $regulation, true);

                return redirect()
                    ->route('operator.predictions.show', $prediction)
                    ->with('success', "Perbaikan dokumen pada {$repairedTarget} telah disimpan, catatan revisi lama dibersihkan, dan skor SAW diperbarui untuk ditinjau ulang Admin.");
            }
        }

        $hasQuestions = $activeComponent->criteria->flatMap->questions->isNotEmpty();

        if (! $hasQuestions) {
            $nextOrder = $this->nextEvaluatedComponentOrder($components, $componentOrder);

            if ($nextOrder !== null) {
                if ($prediction->status === 'draft') {
                    $currentRank = $this->stepRank($prediction->current_component_order ?: 1, $prediction->current_step ?: 'documents');
                    if ($this->stepRank($nextOrder, 'documents') > $currentRank) {
                        $prediction->update([
                            'current_step' => 'documents',
                            'current_component_order' => $nextOrder,
                        ]);
                    }
                }

                return redirect()
                    ->route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $nextOrder])
                    ->with('success', 'Dokumen Komponen '.$componentOrder.' tersimpan! Lanjut ke unggah dokumen Komponen '.$nextOrder.'.');
            }

            $incomplete = $this->resolveFirstIncompleteStep($prediction, $regulation);
            if ($incomplete === null) {
                $this->finalizeAndCalculate($prediction, $regulation, $wasCalculated);

                $message = $wasCalculated
                    ? 'Dokumen Komponen '.$componentOrder.' tersimpan dan skor akhir SAW diperbarui.'
                    : 'Simulasi akreditasi selesai! Skor SAW final berhasil dihitung dan siap ditinjau Admin.';

                return redirect()
                    ->route('operator.predictions.show', $prediction)
                    ->with('success', $message);
            }

            $targetRoute = $incomplete['step'] === 'documents'
                ? 'operator.predictions.documents'
                : 'operator.predictions.questions';

            return redirect()
                ->route($targetRoute, ['prediction' => $prediction, 'component' => $incomplete['order']])
                ->with('success', 'Dokumen Komponen '.$componentOrder.' tersimpan! Silakan lengkapi tahapan yang tersisa.');
        }

        // Advance sequentially to Questions (1-4) for THIS same component
        if ($prediction->status === 'draft') {
            $currentRank = $this->stepRank($prediction->current_component_order ?: 1, $prediction->current_step ?: 'documents');
            if ($this->stepRank($componentOrder, 'questions') > $currentRank) {
                $prediction->update([
                    'current_step' => 'questions',
                    'current_component_order' => $componentOrder,
                ]);
            }
        }

        return redirect()
            ->route('operator.predictions.questions', ['prediction' => $prediction, 'component' => $componentOrder])
            ->with('success', 'Dokumen Komponen '.$componentOrder.' tersimpan! Sekarang silakan jawab pertanyaan evaluasi skala 1–4 per kriteria di Komponen '.$componentOrder.'.');
    }

    /**
     * Remove a single attached supporting document from a prediction component cleanly.
     */
    public function destroyDocument(Request $request, AccreditationPrediction $prediction, AccreditationDocument $document): RedirectResponse
    {
        $operator = $request->user();
        $this->ensurePredictionOwner($prediction, $operator);
        abort_unless($document->prediction_id === $prediction->id && $document->isAccessibleBy($operator), 403);

        $docId = (int) $document->id;
        $docName = $document->file_name;
        if ($document->file_path && Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }

        $document->delete();
        $prediction->syncAdminVerificationStatus();
        NotificationSyncService::deleteForDocument($docId);

        return back()->with('success', "Berkas \"{$docName}\" berhasil dihapus dari daftar dokumen komponen.");
    }

    /**
     * Honest 1-4 Self-Assessment Questions for a single BAN-PDM Component, right after uploading its documents.
     */
    public function questionsStep(Request $request, AccreditationPrediction $prediction): View|RedirectResponse
    {
        $operator = $request->user();
        $this->ensurePredictionOwner($prediction, $operator);
        if ($outdatedRedirect = $this->guardOutdatedDraft($prediction)) {
            return $outdatedRedirect;
        }

        $regulation = $this->resolvePredictionRegulation($prediction);
        if (! $regulation) {
            return redirect()->route('operator.predictions.history')
                ->with('error', 'Pedoman BAN-PDM untuk sesi ini tidak tersedia.');
        }

        $components = $regulation->components->sortBy('sort_order')->values();
        $totalComponents = $components->count();
        $defaultOrder = $prediction->status === 'draft' ? ($prediction->current_component_order ?: 1) : 1;
        $requestedOrder = max(1, min($totalComponents, $request->integer('component', $defaultOrder)));
        $firstIncomplete = $this->resolveFirstIncompleteStep($prediction, $regulation);

        if ($prediction->status === 'draft' && $firstIncomplete !== null) {
            $firstRank = $this->stepRank($firstIncomplete['order'], $firstIncomplete['step']);
            if ($this->stepRank($requestedOrder, 'questions') > $firstRank) {
                $targetRoute = $firstIncomplete['step'] === 'documents'
                    ? 'operator.predictions.documents'
                    : 'operator.predictions.questions';
                $stepLabel = $firstIncomplete['step'] === 'documents'
                    ? 'upload dokumen Komponen '.$firstIncomplete['order']
                    : 'pertanyaan evaluasi Komponen '.$firstIncomplete['order'];

                return redirect()
                    ->route($targetRoute, ['prediction' => $prediction, 'component' => $firstIncomplete['order']])
                    ->with('error', 'Harap selesaikan '.$stepLabel.' terlebih dahulu.');
            }
        }

        /** @var RegulationComponent $activeComponent */
        $activeComponent = $components->get($requestedOrder - 1) ?? $components->first();

        if ($activeComponent->criteria->flatMap->questions->isEmpty()) {
            $incomplete = $this->resolveFirstIncompleteStep($prediction, $regulation);
            if ($incomplete === null) {
                return redirect()->route('operator.predictions.show', $prediction);
            }

            $targetRoute = $incomplete['step'] === 'documents'
                ? 'operator.predictions.documents'
                : 'operator.predictions.questions';

            return redirect()->route($targetRoute, ['prediction' => $prediction, 'component' => $incomplete['order']]);
        }

        $allDocs = $prediction->documents()->latest()->get();
        $componentDocuments = $allDocs->where('regulation_component_id', $activeComponent->id)->values();

        if ($componentDocuments->isEmpty()) {
            return redirect()
                ->route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $requestedOrder])
                ->with('error', 'Unggah minimal 1 dokumen bukti untuk Komponen '.$requestedOrder.' terlebih dahulu sebelum mengisi pertanyaan.');
        }

        $documentsByComponent = $allDocs->groupBy('regulation_component_id');
        $answersByQuestion = $prediction->answers()->pluck('rating', 'regulation_question_id')->all();

        return view($this->resolveOperatorView($operator, 'predictions.questions'), [
            'operator' => $operator,
            'prediction' => $prediction,
            'regulation' => $regulation,
            'components' => $components,
            'activeComponent' => $activeComponent,
            'componentOrder' => $requestedOrder,
            'nextComponentOrder' => $this->nextEvaluatedComponentOrder($components, $requestedOrder),
            'totalComponents' => $totalComponents,
            'componentDocuments' => $componentDocuments,
            'documentsByComponent' => $documentsByComponent,
            'answersByQuestion' => $answersByQuestion,
            'answeredQuestionIds' => array_keys($answersByQuestion),
            'firstIncomplete' => $firstIncomplete,
        ]);
    }

    /**
     * Save 1-4 ratings for the active component, then advance to Next Component Document Upload
     * or calculate final SAW + async notify Admin when the final component is finished.
     */
    public function saveComponentQuestions(Request $request, AccreditationPrediction $prediction): RedirectResponse
    {
        $operator = $request->user();
        $this->ensurePredictionOwner($prediction, $operator);
        if ($outdatedRedirect = $this->guardOutdatedDraft($prediction)) {
            return $outdatedRedirect;
        }

        $regulation = $this->resolvePredictionRegulation($prediction);
        if (! $regulation) {
            return redirect()->route('operator.predictions.history')
                ->with('error', 'Pedoman BAN-PDM untuk sesi ini tidak tersedia.');
        }

        $components = $regulation->components->sortBy('sort_order')->values();
        $totalComponents = $components->count();
        $componentOrder = max(1, min($totalComponents, $request->integer('component_order', 1)));

        if ($prediction->status === 'draft') {
            $firstIncomplete = $this->resolveFirstIncompleteStep($prediction, $regulation);
            if ($firstIncomplete !== null && $this->stepRank($componentOrder, 'questions') > $this->stepRank($firstIncomplete['order'], $firstIncomplete['step'])) {
                $targetRoute = $firstIncomplete['step'] === 'documents'
                    ? 'operator.predictions.documents'
                    : 'operator.predictions.questions';

                return redirect()
                    ->route($targetRoute, ['prediction' => $prediction, 'component' => $firstIncomplete['order']])
                    ->with('error', 'Harap selesaikan tahapan komponen secara berurutan.');
            }
        }

        /** @var RegulationComponent $activeComponent */
        $activeComponent = $components->get($componentOrder - 1);
        $rules = [
            'component_order' => ['required', 'integer', 'min:1', 'max:'.$totalComponents],
            'answers' => ['required', 'array'],
        ];

        $questionCriterionMap = [];
        foreach ($activeComponent->criteria as $criterion) {
            foreach ($criterion->questions as $question) {
                $rules['answers.'.$question->id] = ['required', 'integer', 'min:1', 'max:4'];
                $questionCriterionMap[$question->id] = $criterion->id;
            }
        }

        $validated = $request->validate($rules, [
            'answers.*.required' => 'Seluruh pertanyaan penilaian pada komponen ini wajib dijawab (skala 1–4).',
            'answers.*.integer' => 'Nilai rating pertanyaan harus berupa angka 1 sampai 4.',
            'answers.*.min' => 'Rating minimal adalah 1 (Kurang).',
            'answers.*.max' => 'Rating maksimal adalah 4 (Sangat Baik).',
        ]);

        $wasCalculated = $prediction->status === 'calculated';

        DB::transaction(function () use ($prediction, $activeComponent, $questionCriterionMap, $validated): void {
            foreach ($questionCriterionMap as $qId => $critId) {
                AccreditationPredictionAnswer::updateOrCreate(
                    [
                        'prediction_id' => $prediction->id,
                        'regulation_question_id' => $qId,
                    ],
                    [
                        'regulation_component_id' => $activeComponent->id,
                        'regulation_criterion_id' => $critId,
                        'rating' => (int) $validated['answers'][$qId],
                    ]
                );
            }
        });

        $nextOrder = $this->nextEvaluatedComponentOrder($components, $componentOrder);
        $shouldCalculateNow = ($nextOrder === null)
            || ($wasCalculated && $request->input('after_action') === 'calculate');

        if (! $shouldCalculateNow && $nextOrder !== null) {
            if ($prediction->status === 'draft') {
                $currentRank = $this->stepRank($prediction->current_component_order ?: 1, $prediction->current_step ?: 'documents');
                if ($this->stepRank($nextOrder, 'documents') > $currentRank) {
                    $prediction->update([
                        'current_step' => 'documents',
                        'current_component_order' => $nextOrder,
                    ]);
                }
            }

            return redirect()
                ->route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $nextOrder])
                ->with('success', 'Jawaban Komponen '.$componentOrder.' tersimpan! Selanjutnya unggah dokumen bukti untuk Komponen '.$nextOrder.'.');
        }

        $incomplete = $this->resolveFirstIncompleteStep($prediction, $regulation);
        if ($incomplete !== null) {
            $targetRoute = $incomplete['step'] === 'documents'
                ? 'operator.predictions.documents'
                : 'operator.predictions.questions';

            return redirect()
                ->route($targetRoute, ['prediction' => $prediction, 'component' => $incomplete['order']])
                ->with('error', 'Harap lengkapi seluruh dokumen dan pertanyaan Komponen '.$incomplete['order'].' sebelum menghitung SAW.');
        }

        if ($wasCalculated) {
            $repairedTarget = $this->clearRevisionNotesForComponent($prediction, $activeComponent, $componentOrder);
        }

        $this->finalizeAndCalculate($prediction, $regulation, $wasCalculated);

        $msg = $wasCalculated
            ? "Perbaikan pada {$repairedTarget} berhasil disimpan & dihitung ulang! Catatan revisi sebelumnya telah dibersihkan dan dikirim ulang ke Admin."
            : 'Perhitungan SAW selesai & masuk ke Riwayat Prediksi! Dokumen beserta jawaban Anda juga dikirim secara asinkron ke Admin untuk verifikasi paralel.';

        return redirect()
            ->route('operator.predictions.show', $prediction)
            ->with('success', $msg);
    }

    /**
     * List active prediction runs (or archived ones when ?view=arsip) clearly for the operator's school unit.
     */
    public function history(Request $request): View
    {
        $operator = $request->user();
        $operator->markOperatorWorkflowStep4IfReady();
        $unit = $operator->resolvedSchoolUnit();
        $unitId = $unit?->id ?? $operator->activeUnitId();
        $jenjang = $unit?->jenjang ?? $operator->jenjang;
        $activeRegulation = $jenjang ? AssessmentRegulation::activeForJenjang($jenjang) : null;
        $view = $request->string('view', 'aktif')->value() === 'arsip' ? 'arsip' : 'aktif';

        $baseQuery = AccreditationPrediction::forSchoolUnit($unitId, $operator->id);
        $activeCount = (clone $baseQuery)->active()->count();
        $archivedCount = (clone $baseQuery)->archived()->count();

        $predictions = (clone $baseQuery)
            ->when(
                $view === 'arsip',
                static fn ($q) => $q->archived()->latest('archived_at'),
                static fn ($q) => $q->active()->latest('updated_at')
            )
            ->with(['regulation', 'documents', 'operator'])
            ->withCount([
                'documents as revision_docs_count' => fn ($q) => $q->where('status', DocumentStatus::Revisi),
                'documents as valid_docs_count' => fn ($q) => $q->where('status', DocumentStatus::Valid),
            ])
            ->paginate(10)
            ->withQueryString();

        return view($this->resolveOperatorView($operator, 'predictions.history'), [
            'operator' => $operator,
            'predictions' => $predictions,
            'activeRegulation' => $activeRegulation,
            'view' => $view,
            'activeCount' => $activeCount,
            'archivedCount' => $archivedCount,
        ]);
    }

    /**
     * Archive a simulation so it stays hidden from active history while remaining recoverable.
     */
    public function archive(Request $request, AccreditationPrediction $prediction): RedirectResponse
    {
        $this->ensurePredictionOwner($prediction, $request->user());

        if (! $prediction->isArchived()) {
            $prediction->update(['archived_at' => now()]);
        }

        return redirect()
            ->route('operator.predictions.history')
            ->with('success', "Simulasi \"{$prediction->title}\" berhasil diarsipkan dan masih dapat dipulihkan kapan saja dari tab Arsip.");
    }

    /**
     * Restore an archived simulation back into the active history list.
     */
    public function restore(Request $request, AccreditationPrediction $prediction): RedirectResponse
    {
        $this->ensurePredictionOwner($prediction, $request->user());

        if ($prediction->isArchived()) {
            $prediction->update(['archived_at' => null]);
        }

        return redirect()
            ->route('operator.predictions.history')
            ->with('success', "Simulasi \"{$prediction->title}\" berhasil dipulihkan ke Riwayat Aktif.");
    }

    /**
     * Show detailed SAW results, BAN-PDM version used, recommendations, and component repair buttons.
     */
    public function show(Request $request, AccreditationPrediction $prediction): View
    {
        $operator = $request->user();
        $this->ensurePredictionOwner($prediction, $operator);

        $operator->markOperatorWorkflowStep4IfReady();

        $prediction->load(['regulation.components.criteria.questions', 'documents.component', 'documents.operator', 'answers', 'operator']);
        $regulation = $prediction->regulation;
        $documentsByComponent = $prediction->documents->groupBy('regulation_component_id');

        return view($this->resolveOperatorView($operator, 'predictions.show'), [
            'operator' => $operator,
            'prediction' => $prediction,
            'regulation' => $regulation,
            'documentsByComponent' => $documentsByComponent,
        ]);
    }

    /**
     * Render printable A4 PDF report for a school unit's simulation result, breakdown, document status, and advice.
     */
    public function report(Request $request, AccreditationPrediction $prediction): View
    {
        $operator = $request->user();
        $this->ensurePredictionOwner($prediction, $operator);
        $operator->markOperatorWorkflowStep4IfReady();

        $prediction->load([
            'regulation.components.criteria.questions',
            'documents.component',
            'documents.operator',
            'answers',
            'operator',
            'schoolUnit',
        ]);

        return view($this->resolveOperatorView($operator, 'predictions.report'), [
            'operator' => $operator,
            'prediction' => $prediction,
            'regulation' => $prediction->regulation,
            'documentsByComponent' => $prediction->documents->groupBy('regulation_component_id'),
            'autoPrint' => $request->boolean('autoprint'),
        ]);
    }

    /**
     * Preview an uploaded prediction document belonging strictly to this school unit's prediction run.
     */
    public function previewDocument(Request $request, AccreditationPrediction $prediction, AccreditationDocument $document, FilePreviewService $previewService): BinaryFileResponse|JsonResponse
    {
        $operator = $request->user();
        $this->ensurePredictionOwner($prediction, $operator);
        abort_unless($document->prediction_id === $prediction->id && $document->isAccessibleBy($operator), 403);

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File dokumen tidak ditemukan.');
        }

        return $previewService->buildResponse(
            $request,
            Storage::disk('local')->path($document->file_path),
            $document->file_name,
            $document->file_extension
        );
    }

    /**
     * Permanently delete a draft or prediction history entry, its snapshot files, and synced notifications.
     */
    public function destroy(Request $request, AccreditationPrediction $prediction): RedirectResponse
    {
        $this->ensurePredictionOwner($prediction, $request->user());
        $title = $prediction->title;
        $this->deletePredictionAndFiles($prediction);

        $fromView = (string) $request->input('from_view', '');
        if ($fromView === 'replace_outdated') {
            return redirect()
                ->route('operator.predictions.index')
                ->with('success', "Draft pedoman lama \"{$title}\" berhasil dihapus. Silakan mulai simulasi baru menggunakan pedoman aktif terbaru.");
        }

        if ($fromView === 'index') {
            return redirect()
                ->route('operator.predictions.index')
                ->with('success', "Draft simulasi \"{$title}\" berhasil dihapus permanen.");
        }

        $redirectParams = $fromView === 'arsip' ? ['view' => 'arsip'] : [];

        return redirect()
            ->route('operator.predictions.history', $redirectParams)
            ->with('success', "Riwayat prediksi \"{$title}\" berhasil dihapus permanen beserta dokumen dan notifikasi terkait.");
    }

    /**
     * Block resuming any unfinished draft whose BAN-PDM regulation has been superseded or deactivated.
     */
    private function guardOutdatedDraft(AccreditationPrediction $prediction): ?RedirectResponse
    {
        if (! $prediction->isOutdatedDraft()) {
            return null;
        }

        $oldRegTitle = $prediction->regulation_title_snapshot ?: 'Pedoman Lama';

        return redirect()
            ->route('operator.predictions.index')
            ->with('error', "Draft simulasi \"{$prediction->title}\" tidak dapat dilanjutkan karena masih memakai pedoman lama ({$oldRegTitle}). Silakan hapus draft lama tersebut dan mulai simulasi menggunakan pedoman terbaru.");
    }

    /**
     * Permanently delete all unfinished drafts for a school unit that belong to superseded/inactive regulations.
     */
    private function purgeOutdatedDraftsForUnit(?int $unitId, int $operatorId, AssessmentRegulation $activeRegulation): void
    {
        $drafts = AccreditationPrediction::forSchoolUnit($unitId, $operatorId)
            ->where('status', 'draft')
            ->get();

        foreach ($drafts as $draft) {
            if ($draft->isOutdatedDraft($activeRegulation, true)) {
                $this->deletePredictionAndFiles($draft);
            }
        }
    }

    /**
     * Delete a prediction record along with its stored snapshot files and synced notifications.
     */
    private function deletePredictionAndFiles(AccreditationPrediction $prediction): void
    {
        $predictionId = (int) $prediction->id;
        $prediction->load('documents');
        $documentIds = $prediction->documents->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        DB::transaction(function () use ($prediction): void {
            foreach ($prediction->documents as $doc) {
                if ($doc->file_path && Storage::disk('local')->exists($doc->file_path)) {
                    Storage::disk('local')->delete($doc->file_path);
                }
                $doc->delete();
            }

            $prediction->delete();
        });

        NotificationSyncService::deleteForPrediction($predictionId, $documentIds);
    }

    /**
     * Compute final SAW matrix, generate targeted recommendations, update Riwayat in-place,
     * and dispatch async Admin verification sync without blocking the operator.
     */
    private function finalizeAndCalculate(AccreditationPrediction $prediction, AssessmentRegulation $regulation, bool $isResubmission): void
    {
        $questionRatings = $prediction->answers()
            ->pluck('rating', 'regulation_question_id')
            ->all();

        $sawResult = $this->sawService->calculateScore($regulation, $questionRatings);
        $predictionDocs = $prediction->documents()->get();
        $recommendations = $this->sawService->generateRecommendations($regulation, $sawResult, $predictionDocs);

        $prediction->update([
            'status' => 'calculated',
            'current_step' => 'completed',
            'current_component_order' => max(1, $regulation->components->count()),
            'final_score' => $sawResult['final_score'],
            'predicted_grade' => $sawResult['predicted_grade']['label'],
            'saw_breakdown' => $sawResult,
            'recommendations' => $recommendations,
            'submitted_to_admin_at' => now(),
            'calculated_at' => now(),
        ]);

        // Async dispatch: Operator gets SAW result immediately without waiting on Admin verification
        SyncPredictionSubmissionToAdminJob::dispatchAfterResponse($prediction->id, $isResubmission);
    }

    /**
     * Reset revision status and old Admin notes on repaired component documents so operator UI stays unambiguous.
     */
    private function clearRevisionNotesForComponent(
        AccreditationPrediction $prediction,
        RegulationComponent $component,
        int $componentOrder
    ): string {
        $revisionDocs = $prediction->documents()
            ->where('regulation_component_id', $component->id)
            ->where('status', DocumentStatus::Revisi)
            ->get();

        $codeLabel = $component->code ?: ('Komponen '.$componentOrder);

        if ($revisionDocs->isEmpty()) {
            return $codeLabel;
        }

        $docLabels = $revisionDocs
            ->map(static fn (AccreditationDocument $doc): string => 'ID #'.$doc->id)
            ->implode(', ');

        $prediction->documents()
            ->whereIn('id', $revisionDocs->pluck('id')->all())
            ->update([
                'status' => DocumentStatus::Menunggu->value,
                'admin_notes' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

        $prediction->syncAdminVerificationStatus();

        return "{$codeLabel} ({$docLabels})";
    }

    private function resolvePredictionRegulation(AccreditationPrediction $prediction): ?AssessmentRegulation
    {
        if (! $prediction->regulation_id) {
            return null;
        }

        return AssessmentRegulation::with('components.criteria.questions')->find($prediction->regulation_id);
    }

    /**
     * Linear progress index for interleaved flow: K1 Docs (0) -> K1 Ques (1) -> K2 Docs (2) -> ...
     */
    private function stepRank(int $componentOrder, string $step): int
    {
        return (($componentOrder - 1) * 2) + ($step === 'questions' ? 1 : 0);
    }

    /**
     * Find the earliest component/step in interleaved flow where documents or answers are still missing.
     *
     * @return array{order: int, step: 'documents'|'questions'}|null
     */
    private function resolveFirstIncompleteStep(AccreditationPrediction $prediction, AssessmentRegulation $regulation): ?array
    {
        $docCountsByComponent = $prediction->documents()
            ->selectRaw('regulation_component_id, COUNT(*) as total')
            ->groupBy('regulation_component_id')
            ->pluck('total', 'regulation_component_id')
            ->all();

        $answeredIds = $prediction->answers()->pluck('regulation_question_id')->all();

        foreach ($regulation->components->sortBy('sort_order')->values() as $idx => $component) {
            if ($component->criteria->isEmpty()) {
                continue;
            }

            $order = $idx + 1;

            if (($docCountsByComponent[$component->id] ?? 0) < 1) {
                return ['order' => $order, 'step' => 'documents'];
            }

            foreach ($component->criteria as $criterion) {
                foreach ($criterion->questions as $question) {
                    if (! in_array($question->id, $answeredIds, true)) {
                        return ['order' => $order, 'step' => 'questions'];
                    }
                }
            }
        }

        return null;
    }

    /**
     * Find the 1-based order of the first component that has assessment criteria.
     *
     * @param  \Illuminate\Support\Collection<int, RegulationComponent>  $components
     */
    private function firstEvaluatedComponentOrder(\Illuminate\Support\Collection $components): int
    {
        foreach ($components as $idx => $component) {
            if ($component->criteria->isNotEmpty()) {
                return $idx + 1;
            }
        }

        return 1;
    }

    /**
     * Find the 1-based order of the next component after $afterOrder that has assessment criteria.
     *
     * @param  \Illuminate\Support\Collection<int, RegulationComponent>  $components
     */
    private function nextEvaluatedComponentOrder(\Illuminate\Support\Collection $components, int $afterOrder): ?int
    {
        foreach ($components as $idx => $component) {
            $order = $idx + 1;
            if ($order > $afterOrder && $component->criteria->isNotEmpty()) {
                return $order;
            }
        }

        return null;
    }

    private function ensurePredictionOwner(AccreditationPrediction $prediction, User $operator): void
    {
        if (! $prediction->isAccessibleBy($operator)) {
            abort(403, 'Anda tidak memiliki izin mengakses riwayat prediksi milik sekolah lain.');
        }
    }

    /**
     * Build hierarchical Drive folder tree (with nested subfolders & files) plus root files outside folders.
     *
     * @param  \Illuminate\Support\Collection<int, ArchiveFile>  $archiveFiles
     * @param  list<int>  $attachedArchiveIds
     * @return array{
     *     folders: list<array<string, mixed>>,
     *     root_files: \Illuminate\Support\Collection<int, ArchiveFile>
     * }
     */
    private function buildDriveTree(?int $unitId, int $operatorId, \Illuminate\Support\Collection $archiveFiles, array $attachedArchiveIds): array
    {
        $folders = ArchiveFolder::forSchoolUnit($unitId, $operatorId)->orderBy('name')->get();
        $foldersById = $folders->keyBy('id');

        $rootFiles = $archiveFiles
            ->filter(static fn (ArchiveFile $file): bool => $file->archive_folder_id === null || ! $foldersById->has($file->archive_folder_id))
            ->values();

        if ($folders->isEmpty()) {
            return [
                'folders' => [],
                'root_files' => $rootFiles,
            ];
        }

        $childrenByParent = $folders->groupBy(static function (ArchiveFolder $folder) use ($foldersById): int {
            return ($folder->parent_id !== null && $foldersById->has($folder->parent_id))
                ? (int) $folder->parent_id
                : 0;
        });

        $filesByFolder = $archiveFiles
            ->filter(static fn (ArchiveFile $file): bool => $file->archive_folder_id !== null && $foldersById->has($file->archive_folder_id))
            ->groupBy('archive_folder_id');

        $buildNode = function (ArchiveFolder $folder, array &$visited = []) use (&$buildNode, $childrenByParent, $filesByFolder, $attachedArchiveIds): ?array {
            $folderId = (int) $folder->id;
            if (isset($visited[$folderId])) {
                return null;
            }
            $visited[$folderId] = true;

            $directFiles = $filesByFolder->get($folderId, collect())->values();
            $fileIds = $directFiles->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $searchParts = [strtolower($folder->name)];

            foreach ($directFiles as $df) {
                $searchParts[] = strtolower(trim(($df->title ?? '').' '.$df->file_name));
            }

            $childNodes = [];
            foreach ($childrenByParent->get($folderId, collect()) as $childFolder) {
                $childNode = $buildNode($childFolder, $visited);
                if ($childNode !== null) {
                    $childNodes[] = $childNode;
                    $fileIds = array_merge($fileIds, $childNode['file_ids']);
                    $searchParts[] = $childNode['search_text'];
                }
            }

            $fileIds = array_values(array_unique($fileIds));
            if ($fileIds === []) {
                return null;
            }

            $unattachedIds = array_values(array_diff($fileIds, $attachedArchiveIds));

            return [
                'id' => $folderId,
                'name' => $folder->name,
                'total_files' => count($fileIds),
                'file_ids' => $fileIds,
                'unattached_ids' => $unattachedIds,
                'search_text' => implode(' ', $searchParts),
                'children' => $childNodes,
                'files' => $directFiles,
            ];
        };

        $rootFolderNodes = [];
        foreach ($childrenByParent->get(0, collect()) as $rootFolder) {
            $visited = [];
            $node = $buildNode($rootFolder, $visited);
            if ($node !== null) {
                $rootFolderNodes[] = $node;
            }
        }

        return [
            'folders' => $rootFolderNodes,
            'root_files' => $rootFiles,
        ];
    }

    /**
     * Resolve all accessible ArchiveFile IDs contained inside the selected Drive folders (including subfolders).
     *
     * @param  list<int>  $selectedFolderIds
     * @return list<int>
     */
    private function resolveArchiveFileIdsFromFolders(array $selectedFolderIds, User $operator, ?int $unitId): array
    {
        foreach ($selectedFolderIds as $folderId) {
            $folder = ArchiveFolder::findOrFail($folderId);
            abort_unless($folder->isAccessibleBy($operator), 403);
        }

        $allFolders = ArchiveFolder::forSchoolUnit($unitId, $operator->id)->get(['id', 'parent_id']);
        $childrenByParent = $allFolders->groupBy('parent_id');

        $targetFolderIds = [];
        $queue = $selectedFolderIds;

        while ($queue !== []) {
            $currentId = (int) array_shift($queue);
            if (isset($targetFolderIds[$currentId])) {
                continue;
            }
            $targetFolderIds[$currentId] = true;

            foreach ($childrenByParent->get($currentId, collect()) as $child) {
                $queue[] = (int) $child->id;
            }
        }

        return ArchiveFile::forSchoolUnit($unitId, $operator->id)
            ->whereIn('archive_folder_id', array_keys($targetFolderIds))
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->values()
            ->all();
    }
}
