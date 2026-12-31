<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegulationScope;
use App\Enums\RegulationStatus;
use App\Http\Controllers\Controller;
use App\Models\AssessmentRegulation;
use App\Services\BanPdmDocumentParserService;
use App\Services\FilePreviewService;
use App\Services\SawCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssessmentRegulationController extends Controller
{
    public function __construct(
        private readonly BanPdmDocumentParserService $parserService,
        private readonly SawCalculationService $sawService
    ) {}

    /**
     * Display listing of BAN-PDM assessment regulations with active status per scope and history.
     */
    public function index(Request $request): View
    {
        $query = AssessmentRegulation::with(['uploader', 'approver'])
            ->withCount('components');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('regulation_number', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('jenjang') && $request->string('jenjang')->value() !== 'semua') {
            $query->where('jenjang', $request->string('jenjang')->value());
        }

        if ($request->filled('status') && $request->string('status')->value() !== 'semua') {
            $statusVal = $request->string('status')->value();
            if (in_array($statusVal, ['tidak_aktif', 'inactive'], true)) {
                $query->where('status', '!=', RegulationStatus::Active->value);
            } elseif (in_array($statusVal, ['aktif', 'active'], true)) {
                $query->where('status', RegulationStatus::Active->value);
            } else {
                $query->where('status', $statusVal);
            }
        }

        $regulations = $query->orderByRaw("CASE WHEN status = 'active' THEN 0 WHEN status = 'draft' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $activePaud = AssessmentRegulation::active()
            ->where('jenjang', RegulationScope::Paud->value)
            ->withCount('components')
            ->first();

        $activeDasmen = AssessmentRegulation::active()
            ->where('jenjang', RegulationScope::Dasmen->value)
            ->withCount('components')
            ->first();

        $statusCounts = [
            'all' => AssessmentRegulation::count(),
            'active' => AssessmentRegulation::where('status', RegulationStatus::Active->value)->count(),
            'inactive' => AssessmentRegulation::where('status', '!=', RegulationStatus::Active->value)->count(),
            'draft' => AssessmentRegulation::drafts()->count(),
            'archived' => AssessmentRegulation::archived()->count(),
        ];

        return view('admin.regulations.index', [
            'regulations' => $regulations,
            'scopeOptions' => RegulationScope::cases(),
            'statusOptions' => RegulationStatus::cases(),
            'activePaud' => $activePaud,
            'activeDasmen' => $activeDasmen,
            'statusCounts' => $statusCounts,
        ]);
    }

    /**
     * Show the form for choosing Upload Automatic vs Manual BAN-PDM Regulation creation.
     */
    public function create(): View
    {
        return view('admin.regulations.create', [
            'scopeOptions' => RegulationScope::cases(),
        ]);
    }

    /**
     * Store a newly created BAN-PDM regulation as Draft and redirect to mandatory Review & Edit page.
     */
    public function store(Request $request): RedirectResponse
    {
        $inputMode = $request->input('input_mode', 'upload');
        $fileRequired = $inputMode === 'upload';

        $validated = $this->validateBaseRegulation($request, $fileRequired);

        if ($inputMode === 'manual' && ! empty($validated['components']) && is_array($validated['components'])) {
            $totalManualCriteria = collect($validated['components'])
                ->sum(static fn (array $comp): int => count($comp['criteria'] ?? []));
            if ($totalManualCriteria < 1) {
                return back()
                    ->withInput()
                    ->withErrors(['components' => 'Pedoman minimal harus memiliki 1 kriteria penilaian pada salah satu komponen.']);
            }

            $manualNoteErrors = $this->validateEmptyCriteriaComponentNotes($validated['components']);
            if ($manualNoteErrors !== []) {
                return back()
                    ->withInput()
                    ->withErrors($manualNoteErrors);
            }
        }

        $fileData = [
            'file_path' => null,
            'file_name' => null,
            'file_extension' => null,
            'file_size' => 0,
            'extracted_raw_text' => null,
        ];

        $parsedStructure = null;

        if ($inputMode === 'upload' && $request->hasFile('file')) {
            $uploadedFile = $request->file('file');
            $storedPath = $uploadedFile->store('regulations', 'local');
            $extension = strtolower($uploadedFile->getClientOriginalExtension());
            $absolutePath = Storage::disk('local')->path($storedPath);

            $fileData['file_path'] = $storedPath;
            $fileData['file_name'] = $uploadedFile->getClientOriginalName();
            $fileData['file_extension'] = $extension;
            $fileData['file_size'] = $uploadedFile->getSize();

            $rawText = $this->parserService->extractText($absolutePath, $extension);
            $ocrText = $request->string('ocr_extracted_text')->trim()->value();

            // Check relevance across server text first, then browser-extracted text/OCR,
            // and finally server-side OCR fallback (pdftoppm/tesseract) so garbage/noise never blocks clean text.
            $resolved = $this->resolveValidatedDocumentText($absolutePath, $extension, $rawText, $ocrText);
            $rawText = $resolved['text'];
            $relevance = $resolved['relevance'];

            if (! $relevance['is_valid']) {
                if ($storedPath && Storage::disk('local')->exists($storedPath)) {
                    Storage::disk('local')->delete($storedPath);
                }

                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors([
                        'file' => 'Dokumen ditolak: '.$relevance['reason'].' Pastikan berkas yang Anda pilih adalah dokumen resmi instrumen akreditasi BAN-PDM. Jika ingin membuat aturan tanpa dokumen resmi, silakan pilih Metode 2 (Input Manual).',
                    ]);
            }

            $fileData['extracted_raw_text'] = $rawText;
            $parsedStructure = $this->parserService->parseStructure($rawText);
        }

        $regulation = DB::transaction(function () use ($validated, $fileData, $inputMode, $parsedStructure, $request): AssessmentRegulation {
            $regulation = AssessmentRegulation::create([
                'title' => $validated['title'],
                'regulation_number' => $validated['regulation_number'] ?? null,
                'year' => (int) $validated['year'],
                'jenjang' => $validated['jenjang'],
                'input_mode' => $inputMode,
                'category' => $validated['category'] ?? 'Instrumen Akreditasi BAN-PDM',
                'description' => $validated['description'] ?? null,
                'scoring_rules' => $this->buildScoringRules($validated),
                'extracted_raw_text' => $fileData['extracted_raw_text'],
                'file_path' => $fileData['file_path'],
                'file_name' => $fileData['file_name'],
                'file_extension' => $fileData['file_extension'],
                'file_size' => $fileData['file_size'],
                'is_active' => false,
                'status' => RegulationStatus::Draft,
                'uploaded_by' => $request->user()->id,
            ]);

            if ($inputMode === 'upload' && $parsedStructure !== null) {
                $this->syncStructure($regulation, $parsedStructure['components']);
            } elseif (! empty($validated['components']) && is_array($validated['components'])) {
                $this->syncStructure($regulation, $validated['components']);
            }

            return $regulation;
        });

        $isOcrUsed = $inputMode === 'upload'
            && ! empty($ocrText ?? '')
            && ($fileData['extracted_raw_text'] ?? null) === ($ocrText ?? null);

        $message = $inputMode === 'upload'
            ? ($isOcrUsed
                ? 'Dokumen hasil scan/foto BAN-PDM berhasil dipindai via OCR! Silakan periksa komponen, kriteria, dan bobot SAW di halaman Review sebelum mengesahkan aturan.'
                : ($parsedStructure && ! $parsedStructure['has_weights']
                    ? 'Dokumen BAN-PDM berhasil dibaca otomatis! Karena dokumen tidak mencantumkan bobot resmi, sistem menerapkan pembobotan Equal Weighting (1 / N) per kriteria. Anda masih dapat mengedit bobot, kriteria, dan pertanyaan sebelum disahkan.'
                    : 'Dokumen BAN-PDM berhasil dibaca otomatis! Silakan periksa, sesuaikan bobot SAW, atau edit pertanyaan di halaman Review sebelum mengesahkan aturan.'))
            : 'Draft peraturan manual berhasil dibuat. Silakan tinjau kembali komponen, kriteria, bobot SAW, dan pertanyaan sebelum disahkan.';

        return redirect()
            ->route('admin.regulations.review', $regulation)
            ->with('success', $message);
    }

    /**
     * Mandatory Review, Edit & Approval interface for both Upload and Manual modes.
     */
    public function review(AssessmentRegulation $regulation): View
    {
        $regulation->load(['components.criteria.questions', 'uploader', 'approver']);
        $sawSummary = $this->sawService->normalizeWeights($regulation->components);

        $existingActive = AssessmentRegulation::active()
            ->where('jenjang', $regulation->jenjang)
            ->where('id', '!=', $regulation->id)
            ->first();

        return view('admin.regulations.review', [
            'regulation' => $regulation,
            'sawSummary' => $sawSummary,
            'existingActive' => $existingActive,
            'scopeOptions' => RegulationScope::cases(),
        ]);
    }

    /**
     * Save edited components, SAW weights, criteria, and rating 1-4 questions from Review page,
     * optionally approving & activating the regulation right away.
     */
    public function saveStructure(Request $request, AssessmentRegulation $regulation): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'regulation_number' => ['nullable', 'string', 'max:150'],
            'year' => ['required', 'integer', 'min:2000', 'max:'.(date('Y') + 2)],
            'jenjang' => ['required', new Enum(RegulationScope::class)],
            'description' => ['nullable', 'string', 'max:3000'],
            'grade_a_min' => ['nullable', 'numeric', 'min:50', 'max:100'],
            'grade_b_min' => ['nullable', 'numeric', 'min:40', 'max:99'],
            'grade_c_min' => ['nullable', 'numeric', 'min:30', 'max:98'],
            'components' => ['required', 'array', 'min:1'],
            'components.*.code' => ['nullable', 'string', 'max:30'],
            'components.*.name' => ['required', 'string', 'max:255'],
            'components.*.weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'components.*.assessment_note' => ['nullable', 'string', 'max:500'],
            'components.*.criteria' => ['nullable', 'array'],
            'components.*.criteria.*.code' => ['nullable', 'string', 'max:30'],
            'components.*.criteria.*.title' => ['required_with:components.*.criteria', 'string', 'max:1000'],
            'components.*.criteria.*.weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'components.*.criteria.*.required_document_note' => ['nullable', 'string', 'max:2000'],
            'components.*.criteria.*.questions' => ['required_with:components.*.criteria', 'array', 'min:1'],
            'components.*.criteria.*.questions.*.question_text' => ['required_with:components.*.criteria.*.questions', 'string', 'max:1000'],
            'components.*.criteria.*.questions.*.is_auto_generated' => ['nullable', 'boolean'],
        ], [
            'components.required' => 'Minimal harus ada 1 komponen penilaian.',
            'components.*.name.required' => 'Nama komponen wajib diisi.',
            'components.*.criteria.*.title.required_with' => 'Pernyataan syarat/kriteria wajib diisi.',
            'components.*.criteria.*.questions.required_with' => 'Setiap kriteria minimal harus memiliki 1 pertanyaan penilaian (skala 1-4).',
            'components.*.criteria.*.questions.*.question_text.required_with' => 'Teks pertanyaan tidak boleh kosong.',
        ]);

        $totalCriteria = collect($validated['components'])
            ->sum(static fn (array $comp): int => count($comp['criteria'] ?? []));
        if ($totalCriteria < 1) {
            return back()
                ->withInput()
                ->withErrors(['components' => 'Pedoman minimal harus memiliki 1 kriteria penilaian pada salah satu komponen.']);
        }

        $noteErrors = $this->validateEmptyCriteriaComponentNotes($validated['components']);
        if ($noteErrors !== []) {
            return back()
                ->withInput()
                ->withErrors($noteErrors);
        }

        DB::transaction(function () use ($regulation, $validated): void {
            $regulation->update([
                'title' => $validated['title'],
                'regulation_number' => $validated['regulation_number'] ?? null,
                'year' => (int) $validated['year'],
                'jenjang' => $validated['jenjang'],
                'description' => $validated['description'] ?? null,
                'scoring_rules' => $this->buildScoringRules($validated, $regulation->scoring_rules ?? []),
            ]);

            $this->syncStructure($regulation, $validated['components']);
        });

        if ($request->input('action') === 'save_and_activate') {
            $regulation->refresh();
            $regulation->activateBy($request->user()->id);

            return redirect()
                ->route('admin.regulations.index')
                ->with('success', 'Aturan pedoman BAN-PDM "'.$regulation->title.'" berhasil disahkan dan diaktifkan untuk jenjang '.$regulation->scope_label.'! Aturan aktif sebelumnya otomatis dipindahkan ke Riwayat.');
        }

        $successMessage = $regulation->is_active
            ? 'Perubahan komponen, bobot SAW, kriteria, dan pertanyaan pada pedoman aktif "'.$regulation->title.'" berhasil disimpan.'
            : 'Perubahan komponen, bobot SAW, kriteria, dan pertanyaan draft "'.$regulation->title.'" berhasil disimpan.';

        return redirect()
            ->route('admin.regulations.index')
            ->with('success', $successMessage);
    }

    /**
     * Show the form for editing the basic metadata/file of a regulation.
     */
    public function edit(AssessmentRegulation $regulation): View
    {
        return view('admin.regulations.edit', [
            'regulation' => $regulation,
            'scopeOptions' => RegulationScope::cases(),
        ]);
    }

    /**
     * Update basic metadata or replace supporting file of the regulation.
     */
    public function update(Request $request, AssessmentRegulation $regulation): RedirectResponse
    {
        $validated = $this->validateBaseRegulation($request, false);

        $updateData = [
            'title' => $validated['title'],
            'regulation_number' => $validated['regulation_number'] ?? null,
            'year' => (int) $validated['year'],
            'jenjang' => $validated['jenjang'],
            'category' => $validated['category'] ?? null,
            'description' => $validated['description'] ?? null,
            'scoring_rules' => $this->buildScoringRules($validated, $regulation->scoring_rules ?? []),
        ];

        if ($regulation->input_mode === 'upload' && $request->hasFile('file')) {
            if ($regulation->file_path && Storage::disk('local')->exists($regulation->file_path)) {
                Storage::disk('local')->delete($regulation->file_path);
            }

            $uploadedFile = $request->file('file');
            $updateData['file_path'] = $uploadedFile->store('regulations', 'local');
            $updateData['file_name'] = $uploadedFile->getClientOriginalName();
            $updateData['file_extension'] = strtolower($uploadedFile->getClientOriginalExtension());
            $updateData['file_size'] = $uploadedFile->getSize();
        }

        $regulation->update($updateData);

        return redirect()
            ->route('admin.regulations.review', $regulation)
            ->with('success', 'Informasi dasar peraturan diperbarui. Silakan lanjutkan review sebelum pengesahan.');
    }

    /**
     * Approve/Activate (or Re-activate from History) a single active regulation for its jenjang scope.
     */
    public function activate(Request $request, AssessmentRegulation $regulation): RedirectResponse
    {
        if (! $regulation->hasCompleteStructure()) {
            return redirect()
                ->route('admin.regulations.review', $regulation)
                ->with('error', 'Aturan belum dapat disahkan karena belum memiliki minimal 1 komponen, kriteria, dan pertanyaan rating 1-4. Silakan lengkapi di halaman Review ini.');
        }

        $regulation->activateBy($request->user()->id);

        return redirect()
            ->route('admin.regulations.index')
            ->with('success', 'Peraturan "'.$regulation->title.'" resmi disahkan & diaktifkan untuk '.$regulation->scope_label.'. Aturan sebelumnya pada jenjang ini otomatis masuk ke Riwayat Aturan.');
    }

    /**
     * Download the regulation guideline file.
     */
    public function download(AssessmentRegulation $regulation): StreamedResponse
    {
        if ($regulation->input_mode !== 'upload' || ! $regulation->file_path || ! Storage::disk('local')->exists($regulation->file_path)) {
            abort(404, 'File peraturan tidak tersedia.');
        }

        return Storage::disk('local')->download($regulation->file_path, $regulation->file_name);
    }

    /**
     * Preview the regulation file inline in browser or return structured preview JSON.
     */
    public function preview(Request $request, AssessmentRegulation $regulation, FilePreviewService $previewService): BinaryFileResponse|JsonResponse
    {
        if ($regulation->input_mode !== 'upload' || ! $regulation->file_path || ! Storage::disk('local')->exists($regulation->file_path)) {
            abort(404, 'File peraturan tidak tersedia.');
        }

        return $previewService->buildResponse(
            $request,
            Storage::disk('local')->path($regulation->file_path),
            $regulation->file_name,
            $regulation->file_extension
        );
    }

    /**
     * Remove the specified assessment regulation from storage.
     */
    public function destroy(AssessmentRegulation $regulation): RedirectResponse
    {
        if ($regulation->file_path && Storage::disk('local')->exists($regulation->file_path)) {
            Storage::disk('local')->delete($regulation->file_path);
        }

        $title = $regulation->title;
        $regulation->delete();

        return redirect()
            ->route('admin.regulations.index')
            ->with('success', "Peraturan penilaian \"{$title}\" berhasil dihapus.");
    }

    /**
     * Validate base regulation metadata & optional/required file upload.
     *
     * @return array<string, mixed>
     */
    private function validateBaseRegulation(Request $request, bool $fileRequired): array
    {
        $fileRule = $fileRequired ? ['required'] : ['nullable'];

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'regulation_number' => ['nullable', 'string', 'max:150'],
            'year' => ['required', 'integer', 'min:2000', 'max:'.(date('Y') + 2)],
            'jenjang' => ['required', new Enum(RegulationScope::class)],
            'input_mode' => ['nullable', 'string', 'in:upload,manual'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:3000'],
            'grade_a_min' => ['nullable', 'numeric', 'min:50', 'max:100'],
            'grade_b_min' => ['nullable', 'numeric', 'min:40', 'max:99'],
            'grade_c_min' => ['nullable', 'numeric', 'min:30', 'max:98'],
            'file' => array_merge($fileRule, ['file', 'mimes:pdf,doc,docx,txt,png,jpg,jpeg,webp', 'max:20480']),
            'ocr_extracted_text' => ['nullable', 'string', 'max:500000'],
            'components' => ['nullable', 'array'],
            'components.*.code' => ['nullable', 'string', 'max:30'],
            'components.*.name' => ['required_with:components', 'string', 'max:255'],
            'components.*.weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'components.*.assessment_note' => ['nullable', 'string', 'max:500'],
            'components.*.criteria' => ['nullable', 'array'],
            'components.*.criteria.*.code' => ['nullable', 'string', 'max:30'],
            'components.*.criteria.*.title' => ['required_with:components.*.criteria', 'string', 'max:1000'],
            'components.*.criteria.*.weight' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'components.*.criteria.*.required_document_note' => ['nullable', 'string', 'max:2000'],
            'components.*.criteria.*.questions' => ['nullable', 'array'],
            'components.*.criteria.*.questions.*.question_text' => ['required_with:components.*.criteria.*.questions', 'string', 'max:1000'],
        ], [
            'title.required' => 'Judul peraturan penilaian wajib diisi.',
            'year.required' => 'Tahun pemberlakuan peraturan wajib diisi.',
            'jenjang.required' => 'Target jenjang (PAUD atau DASMEN) wajib dipilih.',
            'file.required' => 'File dokumen BAN-PDM wajib diunggah untuk pembacaan otomatis.',
            'file.mimes' => 'Format file harus berupa PDF, DOCX, TXT, atau Scan Foto (JPG, PNG, WEBP).',
            'file.max' => 'Ukuran file dokumen maksimal 20 MB.',
        ]);
    }

    /**
     * Ensure every component that has 0 criteria specifies a non-empty assessment_note explanation.
     *
     * @param  array<int|string, array<string, mixed>>  $components
     * @return array<string, string>
     */
    private function validateEmptyCriteriaComponentNotes(array $components): array
    {
        $errors = [];

        foreach ($components as $idx => $comp) {
            if (empty($comp['criteria']) && trim((string) ($comp['assessment_note'] ?? '')) === '') {
                $compNum = ((int) $idx) + 1;
                $errors["components.{$idx}.assessment_note"] = "Keterangan / sumber penilaian wajib diisi pada Komponen {$compNum} karena komponen ini tidak memiliki kriteria.";
            }
        }

        return $errors;
    }

    /**
     * Persist nested Components -> Criteria -> Questions structure cleanly.
     *
     * @param  array<int|string, array<string, mixed>>  $componentsData
     */
    private function syncStructure(AssessmentRegulation $regulation, array $componentsData): void
    {
        $regulation->components()->delete();

        $compOrder = 1;
        $globalCritOrder = 1;
        foreach ($componentsData as $compData) {
            $rawWeight = $compData['weight'] ?? null;
            $hasCriteria = ! empty($compData['criteria']);
            $rawNote = trim((string) ($compData['assessment_note'] ?? ''));

            $component = $regulation->components()->create([
                'code' => $compData['code'] ?? ('K-'.$compOrder),
                'name' => $compData['name'],
                'weight' => ($rawWeight !== '' && $rawWeight !== null) ? (float) $rawWeight : null,
                'assessment_note' => (! $hasCriteria && $rawNote !== '') ? $rawNote : null,
                'sort_order' => $compOrder++,
            ]);

            $critOrder = 1;
            foreach ($compData['criteria'] ?? [] as $critData) {
                $critWeight = $critData['weight'] ?? null;
                $criterion = $component->criteria()->create([
                    'code' => $critData['code'] ?? ('C'.$globalCritOrder),
                    'title' => $critData['title'],
                    'weight' => ($critWeight !== '' && $critWeight !== null) ? (float) $critWeight : null,
                    'required_document_note' => $critData['required_document_note'] ?? null,
                    'sort_order' => $critOrder++,
                ]);
                $globalCritOrder++;

                $qOrder = 1;
                foreach ($critData['questions'] ?? [] as $qData) {
                    $qText = is_array($qData) ? ($qData['question_text'] ?? '') : (string) $qData;
                    if (trim($qText) === '') {
                        continue;
                    }

                    $criterion->questions()->create([
                        'question_text' => trim($qText),
                        'scale_1_label' => 'Kurang',
                        'scale_2_label' => 'Cukup Baik',
                        'scale_3_label' => 'Baik',
                        'scale_4_label' => 'Sangat Baik',
                        'is_auto_generated' => is_array($qData) ? (bool) ($qData['is_auto_generated'] ?? false) : false,
                        'sort_order' => $qOrder++,
                    ]);
                }
            }
        }
    }

    /**
     * Resolve and validate document text across fast server extraction, browser OCR/PDF text,
     * and server-side Tesseract OCR fallback so scan noise or missing client OCR does not reject valid files.
     *
     * @return array{
     *     text: string,
     *     relevance: array{
     *         is_valid: bool,
     *         reason: ?string,
     *         matched_keywords_count: int,
     *         components_count: int,
     *         criteria_count: int
     *     }
     * }
     */
    private function resolveValidatedDocumentText(string $absolutePath, string $extension, string $rawText, string $ocrText): array
    {
        $candidates = [];

        if (trim($rawText) !== '') {
            $backendRelevance = $this->parserService->validateDocumentRelevance($rawText);
            if ($backendRelevance['is_valid']) {
                return ['text' => $rawText, 'relevance' => $backendRelevance];
            }
            $candidates[] = ['text' => $rawText, 'relevance' => $backendRelevance];
        }

        if ($ocrText !== '') {
            $ocrRelevance = $this->parserService->validateDocumentRelevance($ocrText);
            if ($ocrRelevance['is_valid']) {
                return ['text' => $ocrText, 'relevance' => $ocrRelevance];
            }
            $candidates[] = ['text' => $ocrText, 'relevance' => $ocrRelevance];
        }

        $serverOcrText = $this->parserService->extractTextWithOcrFallback($absolutePath, $extension);
        if (trim($serverOcrText) !== '') {
            $serverOcrRelevance = $this->parserService->validateDocumentRelevance($serverOcrText);
            if ($serverOcrRelevance['is_valid']) {
                return ['text' => $serverOcrText, 'relevance' => $serverOcrRelevance];
            }
            $candidates[] = ['text' => $serverOcrText, 'relevance' => $serverOcrRelevance];
        }

        if (empty($candidates)) {
            return [
                'text' => '',
                'relevance' => $this->parserService->validateDocumentRelevance(''),
            ];
        }

        usort($candidates, static function (array $a, array $b): int {
            $kwCmp = $b['relevance']['matched_keywords_count'] <=> $a['relevance']['matched_keywords_count'];
            if ($kwCmp !== 0) {
                return $kwCmp;
            }

            return mb_strlen(trim($b['text'])) <=> mb_strlen(trim($a['text']));
        });

        return $candidates[0];
    }

    /**
     * Construct scoring threshold rules array for prediction calculations.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    private function buildScoringRules(array $validated, array $existing = []): array
    {
        return array_merge($existing, [
            'grade_a_min' => isset($validated['grade_a_min']) ? (float) $validated['grade_a_min'] : (float) ($existing['grade_a_min'] ?? 91),
            'grade_b_min' => isset($validated['grade_b_min']) ? (float) $validated['grade_b_min'] : (float) ($existing['grade_b_min'] ?? 81),
            'grade_c_min' => isset($validated['grade_c_min']) ? (float) $validated['grade_c_min'] : (float) ($existing['grade_c_min'] ?? 71),
        ]);
    }
}
