@extends('layouts.admin')

@section('title', 'Pemeriksaan Berkas: ' . ($prediction->operator?->effectiveSchoolName() ?? $prediction->title))
@section('page_title', 'Pemeriksaan Berkas Prediksi')

@section('content')
@php
    $syncBadge = $prediction->adminSyncBadge();
    $submissionDate = $prediction->submitted_to_admin_at ?? $prediction->created_at;
    $reviewedDocumentId = (int) session('reviewed_document_id', 0);
@endphp

<div class="space-y-6">
    <!-- Breadcrumb & Back Navigation -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.monitoring.index') }}"
           class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 hover:text-[#2563EB] transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Kembali ke Monitoring Pengiriman</span>
        </a>

        <div class="flex flex-wrap items-center gap-2.5">
            <span class="text-xs font-mono text-slate-400">ID Sesi Pengiriman:</span>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-[#051847] text-white">
                #{{ $prediction->id }}
            </span>
            <a href="{{ route('admin.monitoring.prediction.report', $prediction) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white text-xs font-bold shadow-2xs transition">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak / Download PDF</span>
            </a>
        </div>
    </div>

    <!-- Editorial Session Header Card -->
    <section class="modern-card p-6 sm:p-8 bg-white border border-[#DCE5F6] shadow-sm relative overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-md text-xs font-bold border {{ $prediction->jenjang?->badgeClasses() ?? 'bg-slate-100 text-slate-700' }}">
                        {{ $prediction->jenjang?->label() ?? 'Satuan Pendidikan' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border {{ $syncBadge['classes'] }}">
                        <span class="w-2 h-2 rounded-full {{ $prediction->admin_sync_status === 'all_valid' ? 'bg-emerald-500' : ($prediction->admin_sync_status === 'has_revision' ? 'bg-rose-500' : 'bg-amber-400 animate-pulse') }}"></span>
                        {{ $syncBadge['label'] }}
                    </span>
                    <span class="text-xs text-slate-400 font-mono">
                        Tahun Ajaran {{ $prediction->academic_year ?? '2025/2026' }}
                    </span>
                </div>

                <div>
                    <h1 class="font-extrabold tracking-tight text-2xl sm:text-3xl font-bold text-[#051847] leading-tight">
                        {{ $prediction->operator?->effectiveSchoolName() ?? $prediction->title }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1">
                        Sesi Prediksi: <strong class="text-slate-800">{{ $prediction->title }}</strong> &bull; 
                        Operator: <strong class="text-slate-800">{{ $prediction->operator?->name ?? '-' }}</strong>
                        @if ($prediction->operator?->npsn)
                            (NPSN: {{ $prediction->operator->npsn }})
                        @endif
                    </p>
                </div>

                <!-- Submission Meta & Date -->
                <div class="p-3.5 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6] flex flex-wrap items-center justify-between gap-4 text-xs">
                    <div class="flex items-center gap-2 text-slate-700">
                        <svg class="w-4 h-4 text-[#2563EB] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>
                            @if ($prediction->submitted_to_admin_at)
                                Tanggal Pengiriman: <strong class="text-[#051847]">{{ $prediction->submitted_to_admin_at->translatedFormat('d F Y, H:i') }} WIB</strong> 
                                <span class="text-slate-400">({{ $prediction->submitted_to_admin_at->diffForHumans() }})</span>
                            @else
                                Tanggal Mulai Sesi: <strong class="text-[#051847]">{{ $prediction->created_at->translatedFormat('d F Y, H:i') }} WIB</strong> 
                                <span class="text-slate-400">({{ $prediction->created_at->diffForHumans() }})</span>
                            @endif
                        </span>
                    </div>

                    <div class="flex items-center gap-2 text-slate-600">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>
                            Pedoman BAN-PDM: <strong class="text-slate-800">{{ $prediction->regulation_title_snapshot ?: ($regulation->title ?? 'IA 2024') }}</strong>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Score & Audit Verification Snapshot -->
            <div class="lg:col-span-4 bg-[#F5F8FE] rounded-2xl p-5 border border-[#DCE5F6] space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#DCE5F6]">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Hasil Self-Assessment</span>
                    <span class="px-2 py-0.5 rounded text-xs font-bold border {{ $prediction->gradeBadgeClasses() }}">
                        Predikat: {{ $prediction->predicted_grade ?: 'Estimasi' }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="p-3 rounded-xl bg-white border border-[#DCE5F6] shadow-2xs">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Skor Mandiri</span>
                        <span class="font-extrabold tracking-tight text-2xl font-bold text-[#051847] mt-0.5 block font-mono">
                            {{ $prediction->final_score ? round((float) $prediction->final_score) : '-' }}
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-white border border-[#DCE5F6] shadow-2xs">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Total Berkas</span>
                        <span class="font-extrabold tracking-tight text-2xl font-bold text-[#2563EB] mt-0.5 block font-mono">
                            {{ $statusCounts['total'] }}
                        </span>
                    </div>
                </div>

                <!-- Verification Progress Breakdown -->
                <div class="space-y-1.5 pt-1 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Valid (ACC):
                        </span>
                        <strong class="text-emerald-700 font-mono">{{ $statusCounts['valid'] }} Berkas</strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            Menunggu Pantauan:
                        </span>
                        <strong class="text-amber-700 font-mono">{{ $statusCounts['menunggu'] }} Berkas</strong>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            Perlu Perbaikan / Revisi:
                        </span>
                        <strong class="text-rose-700 font-mono">{{ $statusCounts['revisi'] }} Berkas</strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Component Grouping Section (Struktur Berdasarkan Komponen Dasar BAN-PDM) -->
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-2 border-b border-[#DCE5F6]">
            <div>
                <h2 class="font-extrabold tracking-tight text-xl font-bold text-[#051847]">
                    Pemeriksaan Berdasarkan Komponen Dasar Akreditasi
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Berkas bukti fisik dan jawaban self-assessment dikelompokkan per Komponen Dasar instrumen BAN-PDM.
                </p>
            </div>
            <span class="text-xs font-mono text-slate-500">
                Total {{ $components->count() }} Komponen Standar
            </span>
        </div>

        @if ($components->isEmpty())
            <div class="modern-card p-8 text-center space-y-2">
                <p class="text-sm font-semibold text-slate-700">Belum ada komponen standar yang terkonfigurasi.</p>
                <p class="text-xs text-slate-400">Silakan pastikan pedoman BAN-PDM aktif atau terhubung dengan jenjang ini.</p>
            </div>
        @else
            @foreach ($components as $cIdx => $comp)
                @php
                    $compOrder = $cIdx + 1;
                    $compDocs = $documentsByComponentId->get($comp->id, collect());
                    if ($compDocs->isEmpty() && isset($comp->name)) {
                        $compDocs = $documentsByComponentName->get($comp->name, collect());
                    }
                    $compAnswers = $answersByComponentId->get($comp->id, collect());

                    $compValid = $compDocs->where('status', \App\Enums\DocumentStatus::Valid)->count();
                    $compRevisi = $compDocs->where('status', \App\Enums\DocumentStatus::Revisi)->count();
                    $compMenunggu = $compDocs->where('status', \App\Enums\DocumentStatus::Menunggu)->count();

                    // Check if any document in this component should be highlighted or was just reviewed
                    $hasHighlight = $highlightDocumentId && $compDocs->contains('id', $highlightDocumentId);
                    $hasReviewedDoc = $reviewedDocumentId > 0 && $compDocs->contains('id', $reviewedDocumentId);
                    $defaultOpen = $cIdx === 0 || $hasHighlight || $hasReviewedDoc;
                @endphp

                <div x-data="{
                        compKey: 'siakre_pred_{{ $prediction->id }}_comp_{{ $compOrder }}',
                        expanded: {{ $defaultOpen ? 'true' : 'false' }},
                        init() {
                            const stored = sessionStorage.getItem(this.compKey);
                            if ({{ $hasHighlight || $hasReviewedDoc ? 'true' : 'false' }}) {
                                this.expanded = true;
                                sessionStorage.setItem(this.compKey, '1');
                            } else if (stored !== null) {
                                this.expanded = stored === '1';
                            }
                        },
                        toggleComp() {
                            this.expanded = !this.expanded;
                            sessionStorage.setItem(this.compKey, this.expanded ? '1' : '0');
                        }
                     }"
                     class="modern-card border border-[#DCE5F6] overflow-hidden transition shadow-2xs {{ $hasHighlight ? 'ring-2 ring-[#2563EB]' : '' }}">
                    
                    <!-- Component Accordion Header -->
                    <button type="button"
                            @click="toggleComp()"
                            class="w-full p-4 sm:p-5 bg-white hover:bg-[#F5F8FE] transition text-left flex items-start justify-between gap-4 cursor-pointer select-none">
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-[#051847] text-white flex items-center justify-center font-bold text-xs shrink-0 mt-0.5 shadow-2xs">
                                {{ $compOrder }}
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold text-sm sm:text-base text-[#051847]">
                                        {{ $comp->name }}
                                    </h3>
                                    @if ($hasHighlight)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EEF4FF] text-[#2563EB] border border-[#B2CCFD]">
                                            Target Notifikasi
                                        </span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-3 mt-1 text-xs text-slate-500">
                                    <span>{{ $compDocs->count() }} Berkas Terlampir</span>
                                    <span>&bull;</span>
                                    <span>{{ $compAnswers->count() }} Butir Self-Assessment</span>
                                    @if ($compDocs->isNotEmpty())
                                        <span>&bull;</span>
                                        <span class="text-emerald-700 font-semibold">{{ $compValid }} Valid</span>
                                        @if ($compRevisi > 0)
                                            <span>&bull;</span>
                                            <span class="text-rose-700 font-semibold">{{ $compRevisi }} Perlu Revisi</span>
                                        @endif
                                        @if ($compMenunggu > 0)
                                            <span>&bull;</span>
                                            <span class="text-amber-700 font-semibold">{{ $compMenunggu }} Menunggu</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 text-slate-400">
                            <span class="text-xs font-semibold text-slate-500 hidden sm:inline" x-text="expanded ? 'Tutup Rincian' : 'Lihat Berkas & Jawaban'"></span>
                            <svg class="w-5 h-5 transition-transform duration-200"
                                 :class="expanded ? 'rotate-180 text-[#2563EB]' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </button>

                    <!-- Component Inner Details: Berkas Terlampir & Jawaban Self-Assessment -->
                    <div x-show="expanded"
                         x-collapse
                         class="border-t border-[#DCE5F6] divide-y divide-[#DCE5F6]">
                        
                        <!-- SUB-BAGIAN 1: Berkas Dokumen yang Terlampir pada Komponen Ini -->
                        <div class="p-4 sm:p-6 bg-[#F5F8FE]/50 space-y-3.5">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                    </svg>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#051847]">
                                        Berkas Bukti Fisik Terlampir ({{ $compDocs->count() }})
                                    </h4>
                                </div>
                                <span class="text-[11px] text-slate-400">
                                    Format didukung: PDF, PNG, JPG, DOCX
                                </span>
                            </div>

                            @if ($compDocs->isEmpty())
                                <div class="p-4 rounded-xl bg-white border border-dashed border-[#B2CCFD] text-center text-xs text-slate-500 italic">
                                    {{ ($comp instanceof \App\Models\RegulationComponent && $comp->criteria->isEmpty())
                                        ? $comp->resolvedEmptyCriteriaNote()
                                        : 'Tidak ada berkas bukti fisik yang diunggah untuk komponen ini.' }}
                                </div>
                            @else
                                <div class="grid grid-cols-1 gap-3">
                                    @foreach ($compDocs as $doc)
                                        @php
                                            $isDocHighlighted = $highlightDocumentId && $doc->id === $highlightDocumentId;
                                            $isJustReviewed = $reviewedDocumentId > 0 && $doc->id === $reviewedDocumentId;
                                        @endphp
                                        <div id="doc-{{ $doc->id }}"
                                             class="scroll-mt-24 p-4 rounded-xl bg-white border transition shadow-2xs space-y-3 {{ $isDocHighlighted ? 'border-[#2563EB] ring-2 ring-[#2563EB]/20 bg-[#EEF4FF]/50' : ($isJustReviewed ? 'border-emerald-300 ring-2 ring-emerald-500/20' : 'border-[#DCE5F6] hover:border-[#B2CCFD]') }}">
                                            
                                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                                <div class="flex items-start gap-3 min-w-0">
                                                    <!-- File Type Icon -->
                                                    <div class="w-9 h-9 rounded-lg bg-[#F5F8FE] border border-[#DCE5F6] flex items-center justify-center text-[#051847] font-bold text-[11px] font-mono shrink-0 shadow-2xs">
                                                        {{ strtoupper($doc->file_extension ?? 'FILE') }}
                                                    </div>

                                                    <div class="min-w-0">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <p class="font-bold text-xs sm:text-sm text-slate-900 truncate">
                                                                {{ $doc->document_title }}
                                                            </p>
                                                            @if ($doc->indicator_code)
                                                                <span class="px-1.5 py-0.2 rounded text-[10px] font-mono font-bold bg-[#F5F8FE] border border-[#DCE5F6] text-slate-700">
                                                                    {{ $doc->indicator_code }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="flex flex-wrap items-center gap-2 mt-0.5 text-[11px] text-slate-400">
                                                            <span>File: {{ $doc->file_name }}</span>
                                                            <span>&bull;</span>
                                                            <span>{{ $doc->formatted_file_size }}</span>
                                                            <span>&bull;</span>
                                                            <span>Diunggah: {{ $doc->created_at->format('d M Y, H:i') }}</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Status Badge & Action Buttons -->
                                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                    @if ($isJustReviewed)
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-600 text-white shadow-2xs">
                                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                            </svg>
                                                            <span>Tersimpan</span>
                                                        </span>
                                                    @endif
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $doc->status->badgeClasses() }}">
                                                        {{ $doc->status->label() }}
                                                    </span>

                                                    <!-- Preview Modal Trigger Button -->
                                                    <button type="button"
                                                            @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                                                'url' => route('admin.monitoring.preview', $doc),
                                                                'name' => $doc->file_name,
                                                                'extension' => strtolower($doc->file_extension ?? pathinfo($doc->file_name, PATHINFO_EXTENSION)),
                                                            ]) }})"
                                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-[#C9DCFE] bg-[#F5F8FE] hover:bg-[#EEF4FF] text-xs font-semibold text-slate-700 transition cursor-pointer shadow-2xs">
                                                        <svg class="w-3.5 h-3.5 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                        </svg>
                                                        <span>Pratinjau</span>
                                                    </button>

                                                    <!-- Download Link -->
                                                    <a href="{{ route('admin.monitoring.download', $doc) }}"
                                                       class="p-1.5 rounded-lg border border-[#C9DCFE] bg-[#F5F8FE] hover:bg-[#EEF4FF] text-slate-600 transition"
                                                       title="Unduh Berkas Asli">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                        </svg>
                                                    </a>
                                                </div>
                                            </div>

                                            @if ($doc->admin_notes)
                                                @php
                                                    $isRevDoc = $doc->status === \App\Enums\DocumentStatus::Revisi;
                                                    $isValidDoc = $doc->status === \App\Enums\DocumentStatus::Valid;
                                                @endphp
                                                <div class="p-4 rounded-xl border space-y-1.5 {{ $isRevDoc ? 'bg-rose-50 border-rose-200 text-rose-950' : ($isValidDoc ? 'bg-emerald-50 border-emerald-200 text-emerald-950' : 'bg-amber-50 border-amber-200 text-amber-950') }}">
                                                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider {{ $isRevDoc ? 'text-rose-800' : ($isValidDoc ? 'text-emerald-800' : 'text-amber-800') }}">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                                        </svg>
                                                        <span>{{ $isRevDoc ? 'Catatan Revisi dari Admin:' : 'Catatan Verifikasi dari Admin:' }}</span>
                                                    </div>
                                                    <p class="text-sm font-medium leading-relaxed whitespace-pre-line pl-6">{{ $doc->admin_notes }}</p>
                                                </div>
                                            @endif

                                            <!-- In-Place Verification Action Form -->
                                            <div x-data="{ openForm: {{ $isDocHighlighted ? 'true' : 'false' }}, selectedStatus: '{{ $doc->status->value }}' }"
                                                 class="pt-3 border-t border-[#EDF2FC]">
                                                <div class="flex flex-wrap items-center justify-between gap-3">
                                                    <button type="button"
                                                            @click="openForm = !openForm"
                                                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border font-bold text-xs sm:text-sm transition cursor-pointer shadow-2xs"
                                                            :class="openForm
                                                                ? 'bg-slate-100 border-slate-300 text-slate-700 hover:bg-slate-200'
                                                                : 'bg-[#EEF4FF] border-[#B2CCFD] text-[#0F327F] hover:bg-[#DDE9FE]'">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                        <span x-text="openForm ? 'Tutup Panel Verifikasi & Feedback' : 'Ubah Status & Beri Catatan Feedback'"></span>
                                                        <svg class="w-4 h-4 transition-transform duration-150"
                                                             :class="openForm ? 'rotate-180' : ''"
                                                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </button>
                                                    @if ($doc->reviewed_at)
                                                        <span class="text-xs text-slate-500">
                                                            Terakhir diverifikasi: <strong class="text-slate-700">{{ $doc->reviewed_at->format('d M Y, H:i') }}</strong>
                                                        </span>
                                                    @endif
                                                </div>

                                                <form x-show="openForm"
                                                      x-transition
                                                      method="POST"
                                                      action="{{ route('admin.monitoring.update-status', $doc) }}"
                                                      @submit="sessionStorage.setItem('siakre_pred_{{ $prediction->id }}_scroll', JSON.stringify({ y: window.scrollY, docId: {{ $doc->id }} }))"
                                                      class="mt-3.5 p-4 sm:p-5 rounded-2xl bg-[#F5F8FE] border border-[#C9DCFE] space-y-4">
                                                    @csrf
                                                    @method('PATCH')

                                                    <div class="space-y-2">
                                                        <label class="block text-xs sm:text-sm font-bold text-slate-800">
                                                            Status Verifikasi Dokumen
                                                        </label>
                                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                                            @foreach ($statusOptions as $statusOpt)
                                                                <label class="flex items-center gap-2.5 p-3 rounded-xl border bg-white cursor-pointer transition hover:border-[#2563EB]/60 has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#EEF4FF]/70 border-[#C9DCFE]">
                                                                    <input type="radio"
                                                                           name="status"
                                                                           x-model="selectedStatus"
                                                                           value="{{ $statusOpt->value }}"
                                                                           class="w-4 h-4 text-[#2563EB] focus:ring-[#2563EB]"
                                                                           @checked($doc->status === $statusOpt)>
                                                                    <span class="text-xs sm:text-sm font-semibold text-slate-800">{{ $statusOpt->label() }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </div>

                                                    <div class="space-y-1.5">
                                                        <label class="block text-xs sm:text-sm font-bold text-slate-800">
                                                            Catatan Feedback untuk Operator
                                                            <span x-show="selectedStatus === 'revisi'" class="text-rose-600 font-semibold">(Wajib diisi jika Perlu Revisi *)</span>
                                                        </label>
                                                        <textarea name="admin_notes"
                                                                  rows="3"
                                                                  :required="selectedStatus === 'revisi'"
                                                                  placeholder="Tuliskan catatan persetujuan atau poin dokumen yang harus diperbaiki oleh operator sekolah..."
                                                                  class="w-full p-3.5 rounded-xl border border-[#C9DCFE] bg-white text-sm leading-relaxed text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10 transition">{{ $doc->admin_notes }}</textarea>
                                                    </div>

                                                    <div class="flex flex-wrap justify-end gap-2.5 pt-1">
                                                        <button type="button"
                                                                @click="openForm = false"
                                                                class="px-4 py-2 rounded-xl border border-[#C9DCFE] bg-white text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                                            Batal
                                                        </button>
                                                        <button type="submit"
                                                                class="px-5 py-2 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white text-xs sm:text-sm font-bold shadow-2xs transition cursor-pointer">
                                                            Simpan Verifikasi &amp; Feedback
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- SUB-BAGIAN 2: Jawaban Self-Assessment (Evaluasi Diri) pada Komponen Ini -->
                        <div class="p-4 sm:p-6 bg-white space-y-3.5">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-[#051847]">
                                        Jawaban Evaluasi Diri (Self-Assessment)
                                    </h4>
                                </div>
                                <span class="text-[11px] text-slate-400 font-mono">
                                    Skala Rating 1 (Terendah) &ndash; 4 (Tertinggi)
                                </span>
                            </div>

                            @if ($compAnswers->isEmpty())
                                <div class="p-4 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6] text-center text-xs text-slate-500 italic">
                                    {{ ($comp instanceof \App\Models\RegulationComponent && $comp->criteria->isEmpty())
                                        ? $comp->resolvedEmptyCriteriaNote()
                                        : 'Belum ada rincian jawaban evaluasi diri yang tercatat untuk komponen ini.' }}
                                </div>
                            @else
                                <div class="overflow-x-auto rounded-xl border border-[#DCE5F6]">
                                    <table class="w-full text-left text-xs border-collapse">
                                        <thead>
                                            <tr class="bg-[#F5F8FE] border-b border-[#DCE5F6] text-[10px] font-bold uppercase text-slate-500">
                                                <th class="py-2.5 px-3.5 w-16">Kode</th>
                                                <th class="py-2.5 px-3.5">Kriteria &amp; Pertanyaan Evaluasi</th>
                                                <th class="py-2.5 px-3 text-center w-28">Skor Mandiri</th>
                                                <th class="py-2.5 px-3.5 w-1/3">Catatan / Bukti Evaluasi Diri</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#EDF2FC]">
                                            @foreach ($compAnswers as $ans)
                                                <tr class="hover:bg-[#F5F8FE]/60 transition">
                                                    <td class="py-2.5 px-3.5 font-mono font-bold text-[#051847] align-top">
                                                        {{ $ans->criterion?->code ?: '-' }}
                                                    </td>
                                                    <td class="py-2.5 px-3.5 align-top">
                                                        <p class="font-bold text-slate-800">{{ $ans->criterion?->title ?? 'Indikator Standar' }}</p>
                                                        @if ($ans->question?->question_text)
                                                            <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">
                                                                {{ $ans->question->question_text }}
                                                            </p>
                                                        @endif
                                                    </td>
                                                    <td class="py-2.5 px-3 text-center align-top">
                                                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded font-bold text-xs font-mono {{ $ans->rating >= 3 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                                            ★ {{ $ans->rating }}/4
                                                        </span>
                                                    </td>
                                                    <td class="py-2.5 px-3.5 text-slate-600 align-top leading-relaxed text-[11px]">
                                                        {{ $ans->notes ?: 'Tidak ada catatan tambahan dari operator.' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const storageKey = 'siakre_pred_{{ $prediction->id }}_scroll';
        const raw = sessionStorage.getItem(storageKey);
        const reviewedDocId = {{ $reviewedDocumentId }};

        if (!raw && !reviewedDocId) {
            return;
        }

        sessionStorage.removeItem(storageKey);

        const restorePosition = function () {
            if (raw) {
                try {
                    const parsed = JSON.parse(raw);
                    const targetEl = parsed.docId ? document.getElementById('doc-' + parsed.docId) : null;
                    if (targetEl) {
                        targetEl.scrollIntoView({ behavior: 'auto', block: 'center' });
                        return;
                    }
                    if (typeof parsed.y === 'number') {
                        window.scrollTo(0, parsed.y);
                        return;
                    }
                } catch (e) {}
            }

            if (reviewedDocId > 0) {
                const el = document.getElementById('doc-' + reviewedDocId);
                if (el) {
                    el.scrollIntoView({ behavior: 'auto', block: 'center' });
                }
            }
        };

        // Run after Alpine initializes accordions so document height & offset are exact
        requestAnimationFrame(function () {
            setTimeout(restorePosition, 60);
        });
    });
</script>
@endpush
