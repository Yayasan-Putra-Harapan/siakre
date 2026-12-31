@extends('layouts.admin')

@section('title', 'Buat / Upload Peraturan Penilaian BAN-PDM')
@section('page_title', 'Buat Aturan BAN-PDM')

@php
    $defaultManualComponents = [
        [
            'code' => 'K-1',
            'name' => 'Kinerja Pendidik dalam Mengelola Proses Pembelajaran',
            'weight' => '',
            'assessment_note' => '',
            'criteria' => [
                [
                    'code' => 'C1',
                    'title' => 'Pendidik menyediakan dukungan sosial emosional bagi peserta didik dalam proses pembelajaran',
                    'weight' => '1.0000',
                    'required_document_note' => 'Hasil observasi proses pembelajaran; Hasil wawancara murid & guru; Modul Ajar / RPPH',
                    'questions' => [
                        ['question_text' => 'Apakah terjadi percakapan bermakna antara guru dan murid dalam proses belajar?'],
                        ['question_text' => 'Apakah murid merasa dihargai/didengar dalam proses belajar?'],
                    ],
                ],
            ],
        ],
    ];
    $initialManualComponents = old('components', $defaultManualComponents);
@endphp

@section('content')
    <div class="w-full"
         x-data="{
             inputMode: '{{ old('input_mode', 'upload') }}',
             activeUploadHelp: null,
             showManualWeightHelp: false,
             components: @js($initialManualComponents),
             get totalManualCriteria() {
                 return this.components.reduce((sum, c) => sum + ((c.criteria || []).length), 0);
             },
             applyEqualWeights() {
                 const total = Math.max(1, this.totalManualCriteria);
                 const eq = (1 / total).toFixed(4);
                 this.components.forEach(c => {
                     c.weight = '';
                     (c.criteria || []).forEach(k => {
                         k.weight = eq;
                     });
                 });
             },
             addComponent() {
                 const idx = this.components.length + 1;
                 this.components.push({
                     code: 'K-' + idx,
                     name: '',
                     weight: '',
                     assessment_note: '',
                     criteria: []
                 });
             },
             get isAllManualCriteriaSameWeight() {
                 if (this.totalManualCriteria === 0) return false;
                 let firstVal = null;
                 for (const c of this.components) {
                     for (const k of (c.criteria || [])) {
                         const val = parseFloat(k.weight);
                         if (k.weight === '' || k.weight === null || isNaN(val) || val <= 0) return false;
                         if (firstVal === null) firstVal = val;
                         else if (Math.abs(val - firstVal) > 0.0005) return false;
                     }
                 }
                 return firstVal !== null && firstVal > 0;
             },
             removeComponent(cIdx) {
                 if (this.components.length > 1) {
                     const wasEqual = this.isAllManualCriteriaSameWeight;
                     this.components.splice(cIdx, 1);
                     if (wasEqual && this.totalManualCriteria > 0) {
                         this.applyEqualWeights();
                     }
                 }
             },
             addCriterion(cIdx) {
                 const wasEqual = this.isAllManualCriteriaSameWeight;
                 const nextCritNum = this.totalManualCriteria + 1;
                 this.components[cIdx].criteria.push({
                     code: 'C' + nextCritNum,
                     title: '',
                     weight: '',
                     required_document_note: '',
                     questions: [{ question_text: '' }]
                 });
                 if (wasEqual && this.totalManualCriteria > 0) {
                     this.applyEqualWeights();
                 }
             },
             removeCriterion(cIdx, kIdx) {
                 if (this.components[cIdx].criteria.length > 0) {
                     const wasEqual = this.isAllManualCriteriaSameWeight;
                     this.components[cIdx].criteria.splice(kIdx, 1);
                     if (wasEqual && this.totalManualCriteria > 0) {
                         this.applyEqualWeights();
                     }
                 }
             },
             addQuestion(cIdx, kIdx) {
                 this.components[cIdx].criteria[kIdx].questions.push({ question_text: '' });
             },
             autoResize(el) {
                 if (!el) return;
                 el.style.height = 'auto';
                 el.style.height = el.scrollHeight + 'px';
             },
             resizeAllTextareas() {
                 this.$nextTick(() => {
                     this.$root.querySelectorAll('textarea[data-autoresize]').forEach((el) => {
                         this.autoResize(el);
                     });
                 });
             },
             init() {
                 this.resizeAllTextareas();
             },
             removeQuestion(cIdx, kIdx, qIdx) {
                 if (this.components[cIdx].criteria[kIdx].questions.length > 1) {
                     this.components[cIdx].criteria[kIdx].questions.splice(qIdx, 1);
                 }
             },

             // In-Browser OCR JS State & Handlers
             ocrState: 'idle',
             ocrProgress: 0,
             ocrStatusText: '',
             ocrExtractedText: @js(old('ocr_extracted_text', '')),
             ocrSourceType: null,
             ocrFileName: '',
             ocrTotalPages: 0,
             ocrCurrentPage: 0,
             showOcrEditor: false,
             selectedFileObj: null,

             handleFileSelected(detail) {
                 if (!detail || !detail.file) return;
                 this.selectedFileObj = detail.file;
                 this.ocrFileName = detail.name || detail.file.name;
                 const ext = (detail.ext || this.ocrFileName.split('.').pop() || '').toLowerCase();
                 this.ocrExtractedText = '';
                 this.ocrProgress = 0;
                 this.showOcrEditor = false;

                 if (['doc', 'docx', 'txt', 'csv'].includes(ext)) {
                     this.ocrSourceType = 'digital_text';
                     this.ocrStatusText = 'Dokumen berformat ' + ext.toUpperCase() + ' akan diproses langsung oleh server secara cepat.';
                     this.ocrState = 'ready';
                 } else if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
                     this.ocrSourceType = 'image';
                     this.ocrStatusText = 'Foto/gambar dokumen terdeteksi. Memulai OCR di browser...';
                     this.runOcrOnImage(detail.file);
                 } else if (ext === 'pdf') {
                     this.inspectPdf(detail.file);
                 }
             },

             resetOcr() {
                 this.ocrState = 'idle';
                 this.ocrProgress = 0;
                 this.ocrStatusText = '';
                 this.ocrExtractedText = '';
                 this.ocrSourceType = null;
                 this.ocrFileName = '';
                 this.ocrTotalPages = 0;
                 this.ocrCurrentPage = 0;
                 this.showOcrEditor = false;
                 this.selectedFileObj = null;
             },

             cancelOcr() {
                 this.ocrState = 'idle';
                 this.ocrStatusText = 'Pemindaian dibatalkan.';
             },

             retryOcr() {
                 if (this.selectedFileObj) {
                     this.handleFileSelected({ file: this.selectedFileObj, name: this.ocrFileName });
                 }
             },

             async extractPageTextWithLines(page) {
                 const textContent = await page.getTextContent();
                 const lines = [];
                 let currentLine = [];
                 let lastY = null;

                 for (const item of (textContent.items || [])) {
                     const str = item.str || '';
                     const y = Array.isArray(item.transform) ? item.transform[5] : null;
                     if (lastY !== null && y !== null && Math.abs(y - lastY) > 4 && currentLine.length > 0) {
                         lines.push(currentLine.join(' ').replace(/\s+/g, ' ').trim());
                         currentLine = [];
                     }
                     if (str.trim() !== '') {
                         currentLine.push(str);
                     }
                     if (item.hasEOL) {
                         lines.push(currentLine.join(' ').replace(/\s+/g, ' ').trim());
                         currentLine = [];
                         lastY = null;
                     } else if (y !== null) {
                         lastY = y;
                     }
                 }

                 if (currentLine.length > 0) {
                     lines.push(currentLine.join(' ').replace(/\s+/g, ' ').trim());
                 }

                 return lines.filter(Boolean).join('\n');
             },

             async inspectPdf(file) {
                 if (typeof window.pdfjsLib === 'undefined') {
                     this.ocrSourceType = 'digital_text';
                     this.ocrStatusText = 'Dokumen PDF akan diproses langsung oleh server.';
                     this.ocrState = 'ready';
                     return;
                 }
                 this.ocrState = 'inspecting';
                 this.ocrStatusText = 'Mendeteksi tipe PDF (teks digital vs hasil scan foto)...';

                 try {
                     const arrayBuffer = await file.arrayBuffer();
                     const loadingTask = window.pdfjsLib.getDocument({ data: arrayBuffer });
                     const pdfDoc = await loadingTask.promise;
                     this.ocrTotalPages = pdfDoc.numPages;

                     let totalDigitalChars = 0;
                     const checkPagesCount = Math.min(pdfDoc.numPages, 3);
                     for (let i = 1; i <= checkPagesCount; i++) {
                         const page = await pdfDoc.getPage(i);
                         const pageText = await this.extractPageTextWithLines(page);
                         totalDigitalChars += pageText.length;
                     }

                     const avgCharsPerPage = checkPagesCount > 0 ? (totalDigitalChars / checkPagesCount) : 0;
                     const isSubstantialDigital = avgCharsPerPage >= 120 || (pdfDoc.numPages <= 2 && totalDigitalChars >= 80);

                     if (isSubstantialDigital) {
                         this.ocrSourceType = 'digital_text';
                         this.ocrStatusText = 'PDF berbasis teks digital terdeteksi (' + pdfDoc.numPages + ' halaman). Menyimpan cadangan teks...';
                         const maxExtractPages = Math.min(pdfDoc.numPages, 120);
                         const extractedPages = [];
                         for (let pageNum = 1; pageNum <= maxExtractPages; pageNum++) {
                             const page = await pdfDoc.getPage(pageNum);
                             const pageText = await this.extractPageTextWithLines(page);
                             if (pageText.length > 0) {
                                 extractedPages.push(pageText);
                             }
                         }
                         this.ocrExtractedText = extractedPages.join('\n\n').trim();
                         this.ocrStatusText = 'PDF berbasis teks digital terdeteksi (' + pdfDoc.numPages + ' halaman). Siap diproses otomatis oleh server & browser.';
                         this.ocrState = 'ready';
                     } else {
                         this.ocrSourceType = 'scanned_pdf';
                         this.ocrStatusText = 'Terdeteksi PDF hasil scan dokumen/foto (' + pdfDoc.numPages + ' halaman). Memulai OCR browser...';
                         await this.runOcrOnScannedPdf(pdfDoc);
                     }
                 } catch (err) {
                     console.warn('PDF inspection fallback:', err);
                     this.ocrSourceType = 'digital_text';
                     this.ocrStatusText = 'Dokumen PDF akan diproses oleh server.';
                     this.ocrState = 'ready';
                 }
             },

             async runOcrOnImage(file) {
                 if (typeof Tesseract === 'undefined') {
                     this.ocrState = 'error';
                     this.ocrStatusText = 'Pustaka Tesseract OCR belum siap. Anda dapat mengetik/menempelkan teks scan secara manual di bawah.';
                     this.showOcrEditor = true;
                     return;
                 }

                 this.ocrState = 'scanning';
                 this.ocrProgress = 10;
                 this.ocrStatusText = 'Mempersiapkan mesin OCR Tesseract...';

                 try {
                     let worker;
                     try {
                         worker = await Tesseract.createWorker('ind', 1, {
                             logger: m => {
                                 if (m.status === 'recognizing text') {
                                     this.ocrProgress = Math.max(15, Math.round(m.progress * 100));
                                     this.ocrStatusText = 'Memindai teks foto (' + this.ocrProgress + '%)...';
                                 } else if (m.status) {
                                     this.ocrStatusText = 'Menyiapkan model: ' + m.status + '...';
                                 }
                             }
                         });
                     } catch (indErr) {
                         console.warn('Fallback to standard OCR model:', indErr);
                         worker = await Tesseract.createWorker('eng', 1, {
                             logger: m => {
                                 if (m.status === 'recognizing text') {
                                     this.ocrProgress = Math.max(15, Math.round(m.progress * 100));
                                 }
                             }
                         });
                     }

                     const ret = await worker.recognize(file);
                     await worker.terminate();

                     const recognized = (ret.data.text || '').trim();
                     if (recognized.length > 0) {
                         this.ocrExtractedText = recognized;
                         this.ocrProgress = 100;
                         this.ocrState = 'done';
                         const words = recognized.split(/\s+/).filter(Boolean).length;
                         this.ocrStatusText = 'Selesai memindai foto! Terdeteksi ' + words + ' kata (' + recognized.length + ' karakter).';
                     } else {
                         this.ocrState = 'error';
                         this.ocrStatusText = 'Teks pada foto kurang jelas. Silakan lengkapi atau koreksi teks pada kotak di bawah.';
                         this.showOcrEditor = true;
                     }
                 } catch (err) {
                     console.error('OCR Error:', err);
                     this.ocrState = 'error';
                     this.ocrStatusText = 'Pemindaian OCR terhenti: ' + (err.message || 'Error') + '. Anda dapat menempelkan teks manual di bawah.';
                     this.showOcrEditor = true;
                 }
             },

             async runOcrOnScannedPdf(pdfDoc) {
                 if (typeof Tesseract === 'undefined') {
                     this.ocrState = 'error';
                     this.ocrStatusText = 'Pustaka Tesseract OCR belum siap. Anda dapat mengetik/menempelkan teks scan secara manual di bawah.';
                     this.showOcrEditor = true;
                     return;
                 }

                 this.ocrState = 'scanning';
                 this.ocrProgress = 5;
                 this.ocrTotalPages = pdfDoc.numPages;
                 this.ocrCurrentPage = 0;
                 let accumulatedText = '';

                 try {
                     let worker;
                     try {
                         worker = await Tesseract.createWorker('ind', 1, {
                             logger: m => {
                                 if (m.status === 'recognizing text' && this.ocrTotalPages > 0) {
                                     const pagePortion = (1 / this.ocrTotalPages);
                                     const baseProgress = (this.ocrCurrentPage - 1) * pagePortion * 100;
                                     this.ocrProgress = Math.min(99, Math.round(baseProgress + (m.progress * pagePortion * 100)));
                                 }
                             }
                         });
                     } catch (indErr) {
                         console.warn('Fallback to standard OCR model for PDF:', indErr);
                         worker = await Tesseract.createWorker('eng', 1);
                     }

                     for (let pageNum = 1; pageNum <= pdfDoc.numPages; pageNum++) {
                         if (this.ocrState !== 'scanning') {
                             await worker.terminate();
                             return;
                         }

                         this.ocrCurrentPage = pageNum;
                         this.ocrStatusText = 'Memindai halaman ' + pageNum + ' dari ' + pdfDoc.numPages + '...';

                         const page = await pdfDoc.getPage(pageNum);
                         const textStr = await this.extractPageTextWithLines(page);

                         if (textStr.length >= 120) {
                             accumulatedText += textStr + '\n\n';
                         } else {
                             const viewport = page.getViewport({ scale: 1.8 });
                             const canvas = document.createElement('canvas');
                             const ctx = canvas.getContext('2d');
                             canvas.height = viewport.height;
                             canvas.width = viewport.width;

                             await page.render({ canvasContext: ctx, viewport: viewport }).promise;

                             const ret = await worker.recognize(canvas);
                             const pageResult = (ret.data.text || '').trim();
                             if (pageResult.length > 0) {
                                 accumulatedText += pageResult + '\n\n';
                             }
                         }

                         this.ocrProgress = Math.round((pageNum / pdfDoc.numPages) * 100);
                     }

                     await worker.terminate();

                     const finalText = accumulatedText.trim();
                     if (finalText.length > 0) {
                         this.ocrExtractedText = finalText;
                         this.ocrProgress = 100;
                         this.ocrState = 'done';
                         const words = finalText.split(/\s+/).filter(Boolean).length;
                         this.ocrStatusText = 'Selesai memindai seluruh ' + pdfDoc.numPages + ' halaman PDF! (' + words + ' kata / ' + finalText.length + ' karakter terdeteksi).';
                     } else {
                         this.ocrState = 'error';
                         this.ocrStatusText = 'Tidak ditemukan teks yang jelas pada PDF scan ini. Silakan tempel teks secara manual di bawah.';
                         this.showOcrEditor = true;
                     }
                 } catch (err) {
                     console.error('PDF OCR Error:', err);
                     this.ocrState = 'error';
                     this.ocrStatusText = 'Pemindaian PDF OCR terhenti: ' + (err.message || 'Error') + '. Anda dapat menempelkan teks manual di bawah.';
                     this.showOcrEditor = true;
                 }
             }
         }">

        <x-admin.page-header
            title="Buat / Upload Peraturan Penilaian BAN-PDM"
            :backUrl="route('admin.regulations.index')"
            backLabel="Kembali ke Daftar Peraturan" />

        <form method="POST" action="{{ route('admin.regulations.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <!-- STEP 1: Target Jenjang Scope (2 Opsi: PAUD vs DASMEN) -->
            <div class="modern-card rounded-xl p-5 sm:p-6 space-y-4 shadow-2xs">
                <div>
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Langkah 1</span>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Pilih Jenjang Pendidikan Sasaran</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    @foreach ($scopeOptions as $scope)
                        <label class="relative flex items-start gap-3.5 p-4 rounded-xl border cursor-pointer transition bg-white hover:bg-[#F5F8FE] has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#EEF4FF]/60 has-[:checked]:ring-1 has-[:checked]:ring-[#2563EB] border-[#DCE5F6] shadow-2xs">
                            <input type="radio"
                                   name="jenjang"
                                   value="{{ $scope->value }}"
                                   class="mt-1 w-4 h-4 text-[#2563EB] focus:ring-[#2563EB]"
                                   @checked(old('jenjang', 'paud') === $scope->value)>
                            <div>
                                <p class="font-bold text-sm sm:text-base text-[#051847]">Jenjang {{ $scope->label() }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $scope->value === 'paud' ? 'Mencakup satuan pendidikan TPA, PAUD, dan TK' : 'Mencakup satuan pendidikan SD, SMP, dan SMA' }}
                                </p>
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('jenjang')
                    <p class="text-xs text-rose-500 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- STEP 2: Identitas Peraturan & Patokan Ambang Nilai -->
            <div class="modern-card rounded-xl p-5 sm:p-6 space-y-4 shadow-2xs">
                <div>
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Langkah 2</span>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Identitas Peraturan &amp; Ambang Nilai Prediksi</h2>
                </div>

                <div>
                    <label for="title" class="block text-xs font-semibold text-slate-700 mb-1">
                        Judul Peraturan / Instrumen BAN-PDM <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="title"
                           id="title"
                           value="{{ old('title') }}"
                           required
                           placeholder="Contoh: Instrumen Akreditasi BAN-PDM PAUD / DASMEN Tahun 2025"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-slate-400">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="sm:col-span-2">
                        <label for="regulation_number" class="block text-xs font-semibold text-slate-700 mb-1">
                            Nomor Peraturan / Keputusan BAN-PDM
                        </label>
                        <input type="text"
                               name="regulation_number"
                               id="regulation_number"
                               value="{{ old('regulation_number') }}"
                               placeholder="Contoh: Kepmendikbudristek No. 246/O/2024"
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-slate-400">
                    </div>
                    <div>
                        <label for="year" class="block text-xs font-semibold text-slate-700 mb-1">
                            Tahun <span class="text-rose-500">*</span>
                        </label>
                        <input type="number"
                               name="year"
                               id="year"
                               value="{{ old('year', date('Y')) }}"
                               min="2000"
                               max="{{ date('Y') + 2 }}"
                               required
                               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-slate-400">
                    </div>
                </div>

                <div class="p-4 rounded-lg bg-slate-50 border border-slate-200">
                    <p class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-1">Patokan Ambang Skor Akhir Prediksi SAW (0 - 100)</p>
                    <p class="text-[11px] text-slate-500 mb-3">91&ndash;100: A (Unggul) &bull; 81&ndash;90: B (Baik) &bull; 71&ndash;80: C (Cukup Baik) &bull; &lt; 71: Tidak Terakreditasi (TT)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="grade_a_min" class="block text-xs font-semibold text-emerald-800 mb-1">Min. A (Unggul)</label>
                            <input type="number" step="0.5" name="grade_a_min" id="grade_a_min" value="{{ old('grade_a_min', 91) }}"
                                   class="w-full px-3 py-1.5 rounded-lg border border-emerald-300 bg-white text-xs sm:text-sm font-bold text-emerald-800 font-mono">
                        </div>
                        <div>
                            <label for="grade_b_min" class="block text-xs font-semibold text-blue-800 mb-1">Min. B (Baik)</label>
                            <input type="number" step="0.5" name="grade_b_min" id="grade_b_min" value="{{ old('grade_b_min', 81) }}"
                                   class="w-full px-3 py-1.5 rounded-lg border border-blue-300 bg-white text-xs sm:text-sm font-bold text-blue-800 font-mono">
                        </div>
                        <div>
                            <label for="grade_c_min" class="block text-xs font-semibold text-amber-800 mb-1">Min. C (Cukup Baik)</label>
                            <input type="number" step="0.5" name="grade_c_min" id="grade_c_min" value="{{ old('grade_c_min', 71) }}"
                                   class="w-full px-3 py-1.5 rounded-lg border border-amber-300 bg-white text-xs sm:text-sm font-bold text-amber-800 font-mono">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-slate-700 mb-1">
                        Ringkasan / Catatan Pedoman
                    </label>
                    <textarea name="description"
                              id="description"
                              rows="2"
                              placeholder="Catatan singkat terkait pemberlakuan instrumen BAN-PDM ini..."
                              class="w-full p-2.5 rounded-lg border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-slate-400">{{ old('description') }}</textarea>
                </div>
            </div>

            <!-- STEP 3: Pilih Cara Pembuatan (Upload Otomatis vs Input Manual) -->
            <div class="modern-card rounded-xl p-5 sm:p-6 space-y-5 shadow-2xs">
                <div>
                    <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Langkah 3</span>
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Pilih Metode Penyusunan Kriteria &amp; Pembobotan SAW</h2>
                </div>

                <input type="hidden" name="input_mode" :value="inputMode">

                <!-- Switcher Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <button type="button"
                            @click="inputMode = 'upload'"
                            :class="inputMode === 'upload' ? 'border-[#2563EB] bg-[#EEF4FF]/70 ring-1 ring-[#2563EB]' : 'border-[#DCE5F6] bg-white hover:bg-[#F5F8FE]'"
                            class="p-4 rounded-xl border text-left transition cursor-pointer shadow-2xs">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#1B4CB8] to-[#2563EB] text-white flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                </svg>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#1B4CB8]">Metode 1 (Otomatis)</span>
                                <h3 class="text-xs sm:text-sm font-bold text-[#051847]">Upload Dokumen Resmi BAN-PDM</h3>
                            </div>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Sistem otomatis membaca isi dokumen, mendeteksi komponen, bobot SAW (jika tercantum), kriteria, dan membuat pertanyaan penilaian skala 1&ndash;4.
                        </p>
                    </button>

                    <button type="button"
                            @click="inputMode = 'manual'; resizeAllTextareas()"
                            :class="inputMode === 'manual' ? 'border-[#2563EB] bg-[#EEF4FF]/70 ring-1 ring-[#2563EB]' : 'border-[#DCE5F6] bg-white hover:bg-[#F5F8FE]'"
                            class="p-4 rounded-xl border text-left transition cursor-pointer shadow-2xs">
                        <div class="flex items-center gap-3 mb-2">
                            <div class="w-9 h-9 rounded-xl bg-[#051847] text-white flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#1B4CB8]">Metode 2 (Manual)</span>
                                <h3 class="text-xs sm:text-sm font-bold text-[#051847]">Input Kriteria &amp; Bobot Manual</h3>
                            </div>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Susun sendiri secara terstruktur komponen penilaian, bobot persentase SAW, daftar butir/kriteria, dan pertanyaan rating 1&ndash;4.
                        </p>
                    </button>
                </div>

                <!-- MODE 1: UPLOAD DOKUMEN BAN-PDM OTOMATIS -->
                <div x-show="inputMode === 'upload'" x-transition class="space-y-4">
                    <div class="p-4 rounded-xl bg-[#EEF4FF]/60 border border-[#C9DCFE] text-xs text-slate-700 space-y-2 leading-relaxed">
                        <p class="font-bold text-[#051847]">Cara Kerja Pembacaan Otomatis Dokumen BAN-PDM:</p>

                        <ul class="space-y-1.5 text-slate-600">
                            <!-- Poin 1 -->
                            <li>
                                <div class="flex items-center gap-2">
                                    <span>&bull; Sistem otomatis mengekstrak dokumen BAN-PDM.</span>
                                    <button type="button"
                                            @click="activeUploadHelp = activeUploadHelp === 'extract' ? null : 'extract'"
                                            :aria-expanded="(activeUploadHelp === 'extract').toString()"
                                            title="Lihat detail bagian yang diekstrak"
                                            class="inline-flex items-center justify-center w-5 h-5 rounded-full border text-[11px] font-extrabold transition cursor-pointer shrink-0"
                                            :class="activeUploadHelp === 'extract'
                                                ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-2xs'
                                                : 'bg-white text-[#1B4CB8] border-[#C9DCFE] hover:bg-[#C9DCFE]/70'">
                                        ?
                                    </button>
                                </div>
                                <div x-show="activeUploadHelp === 'extract'"
                                     x-transition
                                     @click.outside="if (activeUploadHelp === 'extract') activeUploadHelp = null"
                                     style="display: none;"
                                     class="mt-1.5 ml-3 p-2.5 rounded-lg bg-white border border-[#C9DCFE] text-xs text-slate-600 shadow-2xs">
                                    Bagian yang diekstrak meliputi Komponen, Butir / Kriteria, Sub-indikator, serta syarat bukti (E. Bukti) dari PDF/DOCX/TXT BAN-PDM.
                                </div>
                            </li>

                            <!-- Poin 2 -->
                            <li>
                                <div class="flex items-center gap-2">
                                    <span>&bull; Bobot SAW otomatis menyesuaikan isi dokumen.</span>
                                    <button type="button"
                                            @click="activeUploadHelp = activeUploadHelp === 'weight' ? null : 'weight'"
                                            :aria-expanded="(activeUploadHelp === 'weight').toString()"
                                            title="Lihat detail pembobotan SAW"
                                            class="inline-flex items-center justify-center w-5 h-5 rounded-full border text-[11px] font-extrabold transition cursor-pointer shrink-0"
                                            :class="activeUploadHelp === 'weight'
                                                ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-2xs'
                                                : 'bg-white text-[#1B4CB8] border-[#C9DCFE] hover:bg-[#C9DCFE]/70'">
                                        ?
                                    </button>
                                </div>
                                <div x-show="activeUploadHelp === 'weight'"
                                     x-transition
                                     @click.outside="if (activeUploadHelp === 'weight') activeUploadHelp = null"
                                     style="display: none;"
                                     class="mt-1.5 ml-3 p-2.5 rounded-lg bg-white border border-[#C9DCFE] text-xs text-slate-600 shadow-2xs">
                                    Jika bobot SAW resmi tercantum di dokumen, nilai bobot langsung terisi. Jika tidak terdapat bobot resmi, sistem otomatis menerapkan pembobotan merata Equal Weighting (<code class="bg-[#F5F8FE] px-1 rounded border border-[#DCE5F6] font-mono text-[11px]">W_j = 1 / N</code>) yang tetap dapat diedit di Review.
                                </div>
                            </li>

                            <!-- Poin 3 -->
                            <li>
                                <div class="flex items-center gap-2">
                                    <span>&bull; Setiap pertanyaan menggunakan skala penilaian 1&ndash;4.</span>
                                    <button type="button"
                                            @click="activeUploadHelp = activeUploadHelp === 'scale' ? null : 'scale'"
                                            :aria-expanded="(activeUploadHelp === 'scale').toString()"
                                            title="Lihat detail skala penilaian & rumus SAW"
                                            class="inline-flex items-center justify-center w-5 h-5 rounded-full border text-[11px] font-extrabold transition cursor-pointer shrink-0"
                                            :class="activeUploadHelp === 'scale'
                                                ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-2xs'
                                                : 'bg-white text-[#1B4CB8] border-[#C9DCFE] hover:bg-[#C9DCFE]/70'">
                                        ?
                                    </button>
                                </div>
                                <div x-show="activeUploadHelp === 'scale'"
                                     x-transition
                                     @click.outside="if (activeUploadHelp === 'scale') activeUploadHelp = null"
                                     style="display: none;"
                                     class="mt-1.5 ml-3 p-2.5 rounded-lg bg-white border border-[#C9DCFE] text-xs text-slate-600 shadow-2xs">
                                    Skala penilaian 1 (Kurang) &ndash; 4 (Sangat Baik) sesuai rumus normalisasi SAW <code class="bg-[#F5F8FE] px-1 rounded border border-[#DCE5F6] font-mono text-[11px]">r_ij = X_ij / 4</code>.
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div @file-selected="handleFileSelected($event.detail)" @file-cleared="resetOcr()">
                        <x-shared.file-dropzone
                            input-id="file_upload"
                            name="file"
                            accept=".pdf,.doc,.docx,.txt,.png,.jpg,.jpeg,.webp"
                            required-expr="inputMode === 'upload'"
                            disabled-expr="inputMode !== 'upload'"
                            title="Pilih file dari perangkat atau seret berkas ke sini"
                            button-label="Pilih File Resmi BAN-PDM"
                            subtitle="Format: PDF, DOCX, TXT, atau Scan Foto (JPG, PNG, WEBP) (Maksimal 20 MB)"
                            ready-title="File resmi siap diproses &amp; diekstraksi" />
                    </div>
                    @error('file')
                        <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-800 flex items-start gap-2.5 shadow-2xs">
                            <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div class="space-y-1">
                                <p class="font-bold text-rose-900">Validasi Dokumen BAN-PDM Gagal</p>
                                <p class="leading-relaxed text-rose-700">{{ $message }}</p>
                            </div>
                        </div>
                    @enderror

                    <input type="hidden" name="ocr_extracted_text" :value="ocrExtractedText">

                    <!-- OCR LIVE FEEDBACK & PREVIEW BOX -->
                    <div x-show="inputMode === 'upload' && ocrState !== 'idle'"
                         x-transition
                         class="rounded-xl border p-4 space-y-3 shadow-2xs"
                         :class="{
                             'border-sky-300 bg-sky-50/70': ocrState === 'inspecting' || ocrState === 'scanning',
                             'border-emerald-300 bg-emerald-50/60': ocrState === 'done',
                             'border-slate-300 bg-slate-50/70': ocrState === 'ready',
                             'border-amber-300 bg-amber-50/70': ocrState === 'error'
                         }">

                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <template x-if="ocrState === 'scanning' || ocrState === 'inspecting'">
                                    <div class="w-8 h-8 rounded-lg bg-sky-600 text-white flex items-center justify-center shrink-0 animate-pulse">
                                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                    </div>
                                </template>
                                <template x-if="ocrState === 'done'">
                                    <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </template>
                                <template x-if="ocrState === 'ready'">
                                    <div class="w-8 h-8 rounded-lg bg-slate-800 text-white flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                </template>
                                <template x-if="ocrState === 'error'">
                                    <div class="w-8 h-8 rounded-lg bg-amber-600 text-white flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                    </div>
                                </template>

                                <div>
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-xs sm:text-sm font-bold"
                                            :class="{
                                                'text-sky-900': ocrState === 'scanning' || ocrState === 'inspecting',
                                                'text-emerald-900': ocrState === 'done',
                                                'text-slate-900': ocrState === 'ready',
                                                'text-amber-900': ocrState === 'error'
                                            }">
                                            <span x-show="ocrState === 'inspecting'">Memeriksa Format Dokumen...</span>
                                            <span x-show="ocrState === 'scanning'">Sedang Memindai Teks...</span>
                                            <span x-show="ocrState === 'done'">Pemindaian Teks Dokumen Berhasil</span>
                                            <span x-show="ocrState === 'ready'">Dokumen Teks Digital Siap Diproses</span>
                                            <span x-show="ocrState === 'error'">Status Pemindaian Teks Dokumen</span>
                                        </h4>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white border border-slate-200 text-slate-700"
                                              x-text="ocrSourceType === 'image' ? 'Foto / Scan Gambar' : (ocrSourceType === 'scanned_pdf' ? 'PDF Scan Foto' : 'Teks Digital')"></span>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-0.5" x-text="ocrStatusText"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <template x-if="ocrState === 'scanning'">
                                    <button type="button"
                                            @click="cancelOcr()"
                                            class="px-2.5 py-1 rounded-md bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-semibold cursor-pointer">
                                        Batal
                                    </button>
                                </template>
                                <template x-if="ocrState === 'done' || ocrState === 'error'">
                                    <button type="button"
                                            @click="retryOcr()"
                                            class="px-2.5 py-1 rounded-md bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-semibold cursor-pointer">
                                        Pindai Ulang
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Animated Progress Bar -->
                        <template x-if="ocrState === 'scanning'">
                            <div class="space-y-1.5 pt-1">
                                <div class="w-full bg-sky-200/60 rounded-full h-2 overflow-hidden">
                                    <div class="bg-sky-600 h-2 rounded-full transition-all duration-300"
                                         :style="'width: ' + ocrProgress + '%'"></div>
                                </div>
                                <div class="flex justify-between items-center text-[11px] text-sky-800 font-medium">
                                    <span x-text="'Progress: ' + ocrProgress + '%'"></span>
                                    <span class="text-slate-500">Tesseract.js Engine &bull; Bahasa Indonesia</span>
                                </div>
                            </div>
                        </template>

                        <!-- Review & Edit Extracted Scanned Text (Optional) -->
                        <template x-if="ocrExtractedText.length > 0 || ocrState === 'error'">
                            <div class="pt-2 border-t border-slate-200 space-y-2">
                                <div class="flex items-center justify-between">
                                    <button type="button"
                                            @click="showOcrEditor = !showOcrEditor"
                                            class="text-xs font-bold text-slate-800 hover:text-slate-900 inline-flex items-center gap-1.5 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 transition-transform" :class="showOcrEditor ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                        <span>Tinjau / Edit Teks Hasil Scan (Opsional)</span>
                                    </button>
                                    <span class="text-[11px] text-slate-500" x-text="ocrExtractedText.length + ' karakter'"></span>
                                </div>

                                <div x-show="showOcrEditor" x-transition class="space-y-1.5">
                                    <p class="text-[11px] text-slate-500 leading-relaxed">
                                        Sistem akan membedah Komponen, Kriteria (Butir), dan Pertanyaan dari teks ini. Anda dapat mengoreksi typo atau menambahkan judul jika hasil scan foto buram.
                                    </p>
                                    <textarea rows="6"
                                              x-model="ocrExtractedText"
                                              placeholder="Teks hasil scan dokumen BAN-PDM akan tampil di sini..."
                                              class="w-full p-2.5 rounded-lg border border-slate-300 bg-white font-mono text-xs leading-relaxed focus:outline-none focus:ring-2 focus:ring-slate-400"></textarea>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- MODE 2: INPUT MANUAL KOMPONEN, KRITERIA, PEMBOBOTAN & PERTANYAAN -->
                <div x-show="inputMode === 'manual'" x-transition class="space-y-4" style="display: none;">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-200">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900">Builder Komponen, Kriteria &amp; Bobot SAW Manual</h3>
                                <button type="button"
                                        @click="showManualWeightHelp = !showManualWeightHelp"
                                        :aria-expanded="showManualWeightHelp.toString()"
                                        title="Lihat petunjuk pengisian bobot SAW"
                                        class="inline-flex items-center justify-center w-5 h-5 rounded-full border text-[11px] font-extrabold transition cursor-pointer"
                                        :class="showManualWeightHelp
                                            ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-2xs'
                                            : 'bg-[#EEF4FF] text-[#1B4CB8] border-[#C9DCFE] hover:bg-[#C9DCFE]/70'">
                                    ?
                                </button>
                            </div>

                            <div x-show="showManualWeightHelp"
                                 x-transition
                                 @click.outside="showManualWeightHelp = false"
                                 style="display: none;"
                                 class="mt-2.5 p-3 rounded-xl bg-[#F5F8FE] border border-[#C9DCFE] text-xs text-slate-700 space-y-1 max-w-lg shadow-2xs">
                                <div class="flex items-center justify-between gap-2 pb-1 border-b border-[#DCE5F6]">
                                    <span class="font-bold text-[#051847]">Petunjuk Pembobotan SAW</span>
                                    <button type="button"
                                            @click="showManualWeightHelp = false"
                                            class="text-[11px] font-semibold text-slate-400 hover:text-slate-700 cursor-pointer">
                                        Tutup &times;
                                    </button>
                                </div>
                                <p>
                                    Isi bobot SAW per kriteria (<code class="bg-white px-1.5 py-0.5 rounded border border-[#C9DCFE] text-[#051847] font-mono text-[11px]">W_j</code>) atau gunakan Equal Weighting otomatis (<code class="bg-white px-1.5 py-0.5 rounded border border-[#C9DCFE] text-[#051847] font-mono text-[11px]">1/N</code>).
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button"
                                    @click="applyEqualWeights()"
                                    class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition cursor-pointer shadow-2xs">
                                &equals; Equal Weighting (<span x-text="(1 / Math.max(1, totalManualCriteria)).toFixed(4)"></span>)
                            </button>
                            <button type="button"
                                    @click="addComponent()"
                                    class="px-2.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition cursor-pointer shadow-2xs">
                                + Tambah Komponen
                            </button>
                        </div>
                    </div>

                    <template x-for="(comp, cIdx) in components" :key="cIdx">
                        <div class="p-4 rounded-lg border border-slate-200 bg-slate-50/70 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-md bg-slate-900 text-white text-xs font-bold" x-text="'Komponen ' + (cIdx + 1)"></span>
                                <button type="button"
                                        x-show="components.length > 1"
                                        @click="removeComponent(cIdx)"
                                        class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                    Hapus Komponen
                                </button>
                            </div>

                            <input type="hidden" :name="`components[${cIdx}][weight]`" :value="comp.weight" :disabled="inputMode !== 'manual'">

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kode</label>
                                    <input type="text"
                                           :name="`components[${cIdx}][code]`"
                                           x-model="comp.code"
                                           :disabled="inputMode !== 'manual'"
                                           class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-mono font-bold">
                                </div>
                                <div class="sm:col-span-9">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Komponen Penilaian <span class="text-rose-500">*</span></label>
                                    <textarea rows="1"
                                              data-autoresize
                                              :name="`components[${cIdx}][name]`"
                                              x-model="comp.name"
                                              x-init="$nextTick(() => autoResize($el))"
                                              @input="autoResize($el)"
                                              @resize.window="autoResize($el)"
                                              :disabled="inputMode !== 'manual'"
                                              :required="inputMode === 'manual'"
                                              placeholder="Contoh: Kinerja Pendidik dalam Mengelola Proses Pembelajaran"
                                              class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs leading-relaxed resize-none overflow-hidden focus:outline-none focus:ring-2 focus:ring-slate-400"></textarea>
                                </div>
                            </div>

                            <!-- Criteria inside Component -->
                            <div class="space-y-3 pl-2 sm:pl-4 border-l-2 border-slate-300">
                                <template x-if="(comp.criteria || []).length === 0">
                                    <div class="p-3.5 rounded-lg bg-amber-50/70 border border-amber-200 space-y-2.5">
                                        <div class="space-y-0.5">
                                            <label class="block text-xs font-bold text-amber-950">
                                                Keterangan / Sumber Penilaian Komponen <span class="text-rose-500">*</span>
                                            </label>
                                            <p class="text-[11px] text-amber-800/90">
                                                Wajib diisi karena komponen ini tidak memiliki kriteria penilaian (teks ini akan ditampilkan pada halaman Simulasi &amp; Laporan Operator).
                                            </p>
                                        </div>
                                        <input type="text"
                                               :name="`components[${cIdx}][assessment_note]`"
                                               x-model="comp.assessment_note"
                                               :disabled="inputMode !== 'manual'"
                                               :required="inputMode === 'manual'"
                                               maxlength="500"
                                               placeholder="Contoh: Diperhitungkan dari Hasil Analisis Asesmen Nasional"
                                               class="w-full px-3 py-2 rounded-lg border border-amber-300 bg-white text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                        <div class="flex flex-wrap items-center gap-2 pt-0.5">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 shrink-0">Isi Cepat:</span>
                                            <button type="button"
                                                    @click="comp.assessment_note = 'Diperhitungkan dari Hasil Analisis Asesmen Nasional'"
                                                    class="px-3 py-1 rounded-full bg-white hover:bg-amber-100 border border-amber-300 text-[11px] font-semibold text-amber-900 transition cursor-pointer">
                                                Diperhitungkan dari Hasil Analisis Asesmen Nasional
                                            </button>
                                        </div>
                                    </div>
                                </template>
                                <template x-for="(crit, kIdx) in comp.criteria" :key="kIdx">
                                    <div class="p-3 rounded-lg bg-white border border-slate-200 space-y-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-slate-900" x-text="'Kriteria ' + (crit.code || ((cIdx + 1) + '.' + (kIdx + 1)))"></span>
                                            <button type="button"
                                                    @click="removeCriterion(cIdx, kIdx)"
                                                    class="text-xs font-medium text-rose-600 hover:underline cursor-pointer">
                                                Hapus Kriteria
                                            </button>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                                            <div class="sm:col-span-2">
                                                <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Kode</label>
                                                <input type="text"
                                                       :name="`components[${cIdx}][criteria][${kIdx}][code]`"
                                                       x-model="crit.code"
                                                       :disabled="inputMode !== 'manual'"
                                                       placeholder="C1"
                                                       class="w-full px-2 py-1.5 rounded-lg border border-slate-300 text-xs font-mono font-bold">
                                            </div>
                                            <div class="sm:col-span-7">
                                                <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Pernyataan Syarat / Kriteria BAN-PDM <span class="text-rose-500">*</span></label>
                                                <textarea rows="2"
                                                          data-autoresize
                                                          :name="`components[${cIdx}][criteria][${kIdx}][title]`"
                                                          x-model="crit.title"
                                                          x-init="$nextTick(() => autoResize($el))"
                                                          @input="autoResize($el)"
                                                          @resize.window="autoResize($el)"
                                                          :disabled="inputMode !== 'manual'"
                                                          :required="inputMode === 'manual'"
                                                          placeholder="Pernyataan syarat / kriteria BAN-PDM..."
                                                          class="w-full p-2 rounded-lg border border-slate-300 text-xs leading-relaxed resize-none overflow-hidden focus:outline-none focus:ring-2 focus:ring-slate-400"></textarea>
                                            </div>
                                            <div class="sm:col-span-3">
                                                <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Bobot SAW (W_j)</label>
                                                <input type="number"
                                                       step="0.0001"
                                                       min="0"
                                                       max="100"
                                                       :name="`components[${cIdx}][criteria][${kIdx}][weight]`"
                                                       x-model="crit.weight"
                                                       :disabled="inputMode !== 'manual'"
                                                       placeholder="Auto 1/N"
                                                       class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-400">
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-[10px] font-semibold text-slate-500 mb-0.5">Dokumen Bukti Fisik yang Disyaratkan ke Operator</label>
                                            <textarea rows="2"
                                                      data-autoresize
                                                      :name="`components[${cIdx}][criteria][${kIdx}][required_document_note]`"
                                                      x-model="crit.required_document_note"
                                                      x-init="$nextTick(() => autoResize($el))"
                                                      @input="autoResize($el)"
                                                      @resize.window="autoResize($el)"
                                                      :disabled="inputMode !== 'manual'"
                                                      placeholder="Dokumen bukti yang perlu disiapkan operator (opsional)..."
                                                      class="w-full px-2 py-1.5 rounded-lg border border-slate-300 bg-slate-50 text-xs leading-relaxed resize-none overflow-hidden focus:outline-none focus:ring-2 focus:ring-slate-400"></textarea>
                                        </div>

                                        <!-- Questions inside Criterion -->
                                        <div class="space-y-2 pt-1">
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-semibold text-slate-600">Pertanyaan Penilaian (Skala Rating 1&ndash;4)</span>
                                                <button type="button"
                                                        @click="addQuestion(cIdx, kIdx)"
                                                        class="text-xs font-semibold text-slate-700 hover:text-slate-900">
                                                    + Tambah Pertanyaan
                                                </button>
                                            </div>
                                            <template x-for="(q, qIdx) in crit.questions" :key="qIdx">
                                                <div class="flex items-start gap-2">
                                                    <span class="text-xs font-bold text-slate-400 pt-1.5 w-5 shrink-0" x-text="(qIdx + 1) + '.'"></span>
                                                    <textarea rows="1"
                                                              data-autoresize
                                                              :name="`components[${cIdx}][criteria][${kIdx}][questions][${qIdx}][question_text]`"
                                                              x-model="q.question_text"
                                                              x-init="$nextTick(() => autoResize($el))"
                                                              @input="autoResize($el)"
                                                              @resize.window="autoResize($el)"
                                                              :disabled="inputMode !== 'manual'"
                                                              :required="inputMode === 'manual'"
                                                              placeholder="Contoh: Apakah terjadi percakapan antara guru dan murid tentang pembelajaran?"
                                                              class="flex-1 px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs leading-relaxed resize-none overflow-hidden focus:outline-none focus:ring-2 focus:ring-slate-400"></textarea>
                                                    <button type="button"
                                                            x-show="crit.questions.length > 1"
                                                            @click="removeQuestion(cIdx, kIdx, qIdx)"
                                                            class="p-1 text-slate-400 hover:text-rose-600 rounded-md text-xs font-bold cursor-pointer">
                                                        &times;
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>

                                <button type="button"
                                        @click="addCriterion(cIdx)"
                                        class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer shadow-2xs">
                                    + Tambah Kriteria di Komponen Ini
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                <a href="{{ route('admin.regulations.index') }}"
                   class="w-full sm:w-auto text-center px-4 py-2 rounded-xl border border-[#DCE5F6] bg-white text-[#051847] hover:bg-[#EEF4FF] font-semibold text-xs sm:text-sm transition shadow-2xs">
                    Batal
                </a>
                <button type="submit"
                        :disabled="inputMode === 'upload' && (ocrState === 'inspecting' || ocrState === 'scanning')"
                        :class="inputMode === 'upload' && (ocrState === 'inspecting' || ocrState === 'scanning') ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs sm:text-sm shadow-sm shadow-[#2563EB]/25 transition">
                    <span x-text="inputMode === 'upload' ? (ocrState === 'inspecting' ? 'Memeriksa PDF...' : (ocrState === 'scanning' ? 'Sedang Memindai Teks (' + ocrProgress + '%)...' : 'Proses Dokumen & Lanjut ke Review →')) : 'Simpan Draft & Lanjut ke Review →'"></span>
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <!-- PDF.js for rendering scanned PDF pages to canvas in browser -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
        if (window.pdfjsLib) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }
    </script>
    <!-- Tesseract.js v5 for in-browser OCR (No server dependencies, works in any hosting) -->
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
@endpush
