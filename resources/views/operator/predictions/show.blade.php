@extends('layouts.operator')

@section('title', 'Hasil Simulasi Nilai - ' . $prediction->title)
@section('page_title', 'Hasil Simulasi')

@php
    $opUnit = $operator->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opTheme = $opJenjang->themeColors();
    $breakdown = $prediction->saw_breakdown ?? [];
    $recommendations = $prediction->recommendations ?? [];
    $syncBadge = $prediction->adminSyncBadge();
    $components = $regulation?->components->sortBy('sort_order')->values() ?? collect();
    $firstEvaluatedIdx = $components->search(static fn ($c): bool => $c->criteria->isNotEmpty());
    $firstEvaluatedOrder = $firstEvaluatedIdx !== false ? ($firstEvaluatedIdx + 1) : 1;

    $rawScore = min(100, max(0, (float) $prediction->final_score));
    $scorePctFormatted = (string) round($rawScore);
    $docsWithAdminNotes = $prediction->documents->filter(static fn ($d): bool => filled($d->admin_notes))->values();

    $headlineText = $recommendations['headline'] ?? ('Skor Akhir: ' . $scorePctFormatted);
    $headlineText = preg_replace_callback('/\b(\d+(?:\.\d+)?)\s*%/', static function (array $matches): string {
        return (string) round((float) $matches[1]);
    }, (string) $headlineText);
@endphp

@section('content')
<div class="space-y-6">

    <x-operator.page-header
        :title="$prediction->title"
        :backUrl="route('operator.predictions.history')"
        backLabel="Kembali ke Riwayat"
        :badge="$syncBadge['label']">
        <x-slot:actions>
            <a href="{{ route('operator.predictions.report', $prediction) }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-800 transition">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak / Download PDF</span>
            </a>
            <a href="{{ route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $firstEvaluatedOrder]) }}"
               class="op-hover-border px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 transition">
                Perbaiki Dokumen
            </a>
            <a href="{{ route('operator.predictions.questions', ['prediction' => $prediction, 'component' => $firstEvaluatedOrder]) }}"
               class="px-4 py-2 rounded-xl text-white text-xs font-bold transition hover:opacity-95"
               style="background-color: {{ $opTheme['primary'] }};">
                Edit Jawaban &amp; Hitung Ulang
            </a>
        </x-slot:actions>
    </x-operator.page-header>

    @if ($prediction->isArchived())
        <section class="thunderbird-card p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-amber-200 bg-amber-50/70">
            <div class="space-y-0.5">
                <p class="text-xs font-extrabold text-amber-900 uppercase tracking-wider">Simulasi Diarsipkan</p>
                <p class="text-xs text-amber-800">
                    Simulasi ini sedang disembunyikan dari Riwayat Aktif. Anda dapat memulihkannya kembali kapan saja.
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('operator.predictions.history', ['view' => 'arsip']) }}"
                   class="px-3.5 py-2 rounded-xl border border-amber-200 bg-white text-xs font-semibold text-amber-900 hover:bg-amber-50 transition">
                    Lihat Arsip
                </a>
                <form method="POST" action="{{ route('operator.predictions.restore', $prediction) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                        Pulihkan ke Riwayat Aktif
                    </button>
                </form>
            </div>
        </section>
    @endif

    <!-- Featured Gradient Result Card -->
    <section class="rounded-2xl p-6 sm:p-8 text-white shadow-md grid grid-cols-1 lg:grid-cols-12 gap-6 items-center"
             style="background: {{ $opTheme['hero_gradient'] ?? $opTheme['dark'] }};">
        <div class="lg:col-span-7 space-y-3">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold text-white">
                <span>{{ $prediction->regulation_title_snapshot }}</span>
                <span>&bull;</span>
                <span>Tahun {{ $prediction->regulation_year_snapshot }}</span>
            </span>

            <h2 class="text-xl sm:text-3xl font-extrabold text-white leading-tight">
                {{ $headlineText }}
            </h2>

            @if (!empty($recommendations['summary']))
                <p class="text-xs sm:text-sm text-white/90 leading-relaxed max-w-2xl">
                    {{ $recommendations['summary'] }}
                </p>
            @endif

            <div class="pt-1 text-xs text-white/80">
                Terakhir dihitung: <strong class="text-white">{{ $prediction->calculated_at?->translatedFormat('d M Y, H:i') }}</strong>
            </div>
        </div>

        <div class="lg:col-span-5 grid grid-cols-2 gap-3.5">
            <div class="p-5 rounded-2xl bg-white/15 backdrop-blur-xs text-center flex flex-col justify-center">
                <span class="text-[11px] font-bold uppercase tracking-wider text-white/85">Skor Akhir</span>
                <span class="text-3xl sm:text-4xl font-extrabold text-white mt-1.5">{{ $scorePctFormatted }}</span>
                @if ($prediction->final_score !== null)
                    <span class="text-[11px] font-medium text-white/75 mt-1 font-mono">Eksak SAW: {{ number_format((float) $prediction->final_score, 3) }}</span>
                @endif
            </div>
            <div class="p-5 rounded-2xl bg-white text-center flex flex-col justify-center shadow-sm">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Predikat</span>
                <span class="text-lg sm:text-xl font-extrabold mt-1.5" style="color: {{ $opTheme['dark'] }};">
                    {{ $prediction->predicted_grade }}
                </span>
            </div>
        </div>
    </section>

    <!-- Quick Repair Bar -->
    @if ($components->isNotEmpty())
        <section class="thunderbird-card p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                Perbaiki Dokumen per Bagian
            </h3>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @foreach ($components as $idx => $comp)
                    @if ($comp->criteria->isNotEmpty())
                        <a href="{{ route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $idx + 1]) }}"
                           class="op-hover-tile px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-800 text-xs font-bold transition">
                            Bagian {{ $idx + 1 }} &rarr;
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    <!-- Catatan & Feedback Verifikasi dari Admin -->
    @if ($docsWithAdminNotes->isNotEmpty())
        <section class="thunderbird-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl flex items-center justify-center border shrink-0"
                         style="background-color: #FFF0F0; border-color: #FFC1C1; color: #DB0000;">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Catatan Verifikasi dari Admin</h3>
                        <p class="text-xs text-slate-500">Masukan langsung dari Admin untuk setiap dokumen yang sudah diperiksa.</p>
                    </div>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold border"
                      style="background-color: {{ $opTheme['light'] }}; border-color: {{ $opTheme['soft_border'] }}; color: {{ $opTheme['dark'] }};">
                    {{ $docsWithAdminNotes->count() }} Catatan
                </span>
            </div>

            <div class="space-y-3">
                @foreach ($docsWithAdminNotes as $notedDoc)
                    @php
                        $isRevisionNote = $notedDoc->status === \App\Enums\DocumentStatus::Revisi;
                        $isValidNote = $notedDoc->status === \App\Enums\DocumentStatus::Valid;
                        $docComponentOrder = $components->search(static fn ($c): bool => (int) $c->id === (int) $notedDoc->regulation_component_id);
                        $repairCompOrder = $docComponentOrder !== false ? ($docComponentOrder + 1) : 1;
                    @endphp
                    <div class="p-4 sm:p-5 rounded-2xl border-l-4 border border-slate-200 space-y-2.5"
                         style="{{ $isRevisionNote
                            ? 'background-color: #FFF0F0; border-left-color: #DB0000; border-color: #FFC1C1;'
                            : ($isValidNote
                                ? 'background-color: #F0FDF4; border-left-color: #16A34A; border-color: #BBF7D0;'
                                : 'background-color: #FFFBEB; border-left-color: #D97706; border-color: #FDE68A;') }}">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <span class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">
                                    {{ $notedDoc->document_title ?: $notedDoc->file_name }}
                                </span>
                                @if ($notedDoc->component)
                                    <span class="px-2 py-0.5 rounded-md bg-white/80 border border-slate-200 text-[11px] font-semibold text-slate-700">
                                        {{ $notedDoc->component->code ?: $notedDoc->component->name }}
                                    </span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $notedDoc->status->badgeClasses() }}">
                                    {{ $notedDoc->status->label() }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button"
                                        @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                            'url' => route('operator.predictions.document-preview', ['prediction' => $prediction, 'document' => $notedDoc]),
                                            'name' => $notedDoc->file_name,
                                            'extension' => strtolower($notedDoc->file_extension ?? pathinfo($notedDoc->file_name, PATHINFO_EXTENSION)),
                                        ]) }})"
                                        class="op-hover-border px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 transition cursor-pointer">
                                    Pratinjau File
                                </button>
                                @if ($isRevisionNote)
                                    <a href="{{ route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $repairCompOrder]) }}"
                                       class="px-3.5 py-1.5 rounded-xl text-white text-xs font-bold transition hover:opacity-95"
                                       style="background-color: {{ $opTheme['primary'] }};">
                                        Perbaiki Berkas &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider {{ $isRevisionNote ? 'text-[#900C0C]' : ($isValidNote ? 'text-emerald-800' : 'text-amber-800') }}">
                                {{ $isRevisionNote ? 'Catatan Revisi Admin:' : 'Catatan Admin:' }}
                            </p>
                            <p class="text-xs sm:text-sm font-medium text-slate-800 leading-relaxed whitespace-pre-line">{{ $notedDoc->admin_notes }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Saran & Rekomendasi -->
    <section class="thunderbird-card p-5 sm:p-6 space-y-4">
        <h3 class="text-base sm:text-lg font-extrabold text-slate-900 pb-3 border-b border-slate-100">
            Saran Perbaikan
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
            @foreach ($recommendations['items'] ?? [] as $item)
                @php
                    $isHigh = ($item['priority'] ?? 'medium') === 'high';
                    $adviceText = preg_replace_callback('/\b(\d+)\.(\d{2,})\b/', static function (array $matches): string {
                        return number_format((float) ($matches[1] . '.' . $matches[2]), 1);
                    }, (string) ($item['advice'] ?? ''));
                    $adviceText = preg_replace(
                        '/Skor rata-rata butir masih\s+(\d+(?:\.\d+)?)\/4(?:\.0)?\s*\(r_ij\s*=\s*\d+(?:\.\d+)?\)/i',
                        'Nilai kriteria ini masih rendah (rata-rata $1 dari nilai maksimal 4)',
                        (string) $adviceText
                    );
                    $adviceText = preg_replace(
                        '/Skor butir masih rendah\s*\(rata-rata\s*=\s*(\d+(?:\.\d+)?)\/4(?:\.0)?\)/i',
                        'Nilai kriteria ini masih rendah (rata-rata $1 dari nilai maksimal 4)',
                        (string) $adviceText
                    );
                    $adviceText = preg_replace(
                        '/Skor cukup baik\s*\((?:rata-rata\s*=\s*)?(\d+(?:\.\d+)?)\/4(?:\.0)?\)/i',
                        'Nilai kriteria ini sudah cukup baik (rata-rata $1 dari nilai maksimal 4)',
                        (string) $adviceText
                    );
                    $adviceText = preg_replace(
                        '/\(r_ij\s*=\s*(\d+(?:\.\d+)?)\)/i',
                        isset($item['avg_rating']) ? '(rata-rata ' . number_format((float) $item['avg_rating'], 1) . ' dari nilai maksimal 4)' : '(rata-rata $1)',
                        (string) $adviceText
                    );
                    $adviceText = preg_replace(
                        '/(\d+(?:\.\d+)?)\/4\.0\b/',
                        '$1 dari nilai maksimal 4',
                        (string) $adviceText
                    );
                @endphp
                <div class="p-4 rounded-2xl border-l-4 space-y-2"
                     style="{{ $isHigh ? 'background-color: #FFF0F0; border-left-color: #FC0606;' : 'background-color: #F8FAFC; border-left-color: #94A3B8;' }}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white"
                                  style="background-color: {{ $isHigh ? '#FC0606' : '#475569' }};">
                                {{ $isHigh ? 'Prioritas' : (($item['priority'] ?? '') === 'low' ? 'Baik' : 'Saran') }}
                            </span>
                            <span class="text-xs font-mono font-bold text-slate-800">{{ $item['criterion_code'] }}</span>
                        </div>
                        <a href="{{ route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $item['component_order'] ?? 1]) }}"
                           class="text-xs font-bold hover:underline" style="color: {{ $opTheme['dark'] }};">
                            Perbaiki Bagian {{ $item['component_order'] ?? 1 }} &rarr;
                        </a>
                    </div>

                    <p class="text-xs sm:text-sm font-bold text-slate-900">{{ $item['criterion_title'] }}</p>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ $adviceText }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Rincian Nilai & Dokumen -->
    <section class="thunderbird-card overflow-hidden">
        <div class="px-5 py-4 bg-slate-50 border-b border-slate-200/80">
            <h3 class="text-sm sm:text-base font-extrabold text-slate-900">Rincian Nilai &amp; Status Dokumen</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table text-left text-xs">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kriteria</th>
                        <th class="text-center">Nilai</th>
                        <th class="text-center">Bobot</th>
                        <th class="text-right">Kontribusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($components as $cIdx => $comp)
                        @php
                            $compDocs = $documentsByComponent->get($comp->id, collect());
                        @endphp
                        <tr class="bg-slate-50/70">
                            <td colspan="5" class="py-3 px-4 space-y-2">
                                <div class="flex items-start justify-between gap-6">
                                    <span class="text-sm font-bold text-slate-900 max-w-[68%] leading-snug">Bagian {{ $cIdx + 1 }}: {{ $comp->name }}</span>
                                    <span class="text-xs text-right {{ $comp->criteria->isEmpty() && $compDocs->isEmpty() ? 'italic text-slate-500 max-w-[32%]' : 'text-slate-500 font-semibold shrink-0 whitespace-nowrap' }}">
                                        {{ $comp->criteria->isEmpty() && $compDocs->isEmpty() ? $comp->resolvedEmptyCriteriaNote() : $compDocs->count() . ' Dokumen' }}
                                    </span>
                                </div>
                                @if ($compDocs->isNotEmpty())
                                    <div class="space-y-2.5 pt-1">
                                        @foreach ($compDocs as $doc)
                                            @php
                                                $isRevDoc = $doc->status === \App\Enums\DocumentStatus::Revisi;
                                                $isValidDoc = $doc->status === \App\Enums\DocumentStatus::Valid;
                                            @endphp
                                            <div class="p-3.5 rounded-xl bg-white border transition {{ $isRevDoc && $doc->admin_notes ? 'border-[#FFC1C1]' : 'border-slate-200' }}">
                                                <div class="flex flex-wrap items-center justify-between gap-2.5">
                                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                                        <button type="button"
                                                                @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                                                    'url' => route('operator.predictions.document-preview', ['prediction' => $prediction, 'document' => $doc]),
                                                                    'name' => $doc->file_name,
                                                                    'extension' => strtolower($doc->file_extension ?? pathinfo($doc->file_name, PATHINFO_EXTENSION)),
                                                                ]) }})"
                                                                class="text-xs sm:text-sm font-bold text-slate-900 hover:underline cursor-pointer text-left truncate max-w-md">
                                                            {{ $doc->file_name }}
                                                        </button>
                                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $doc->status->badgeClasses() }}">
                                                            {{ $doc->status->label() }}
                                                        </span>
                                                    </div>

                                                    <div class="flex items-center gap-2 shrink-0">
                                                        <button type="button"
                                                                @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                                                    'url' => route('operator.predictions.document-preview', ['prediction' => $prediction, 'document' => $doc]),
                                                                    'name' => $doc->file_name,
                                                                    'extension' => strtolower($doc->file_extension ?? pathinfo($doc->file_name, PATHINFO_EXTENSION)),
                                                                ]) }})"
                                                                class="px-3 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 cursor-pointer">
                                                            Pratinjau
                                                        </button>
                                                        @if ($isRevDoc)
                                                            <a href="{{ route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $cIdx + 1]) }}"
                                                               class="px-3 py-1 rounded-lg text-white text-xs font-bold transition hover:opacity-95"
                                                               style="background-color: {{ $opTheme['primary'] }};">
                                                                Perbaiki
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>

                                                @if ($doc->admin_notes)
                                                    <div class="mt-2.5 p-3 sm:p-3.5 rounded-xl border-l-4 space-y-1"
                                                         style="{{ $isRevDoc
                                                            ? 'background-color: #FFF0F0; border-left-color: #DB0000;'
                                                            : ($isValidDoc
                                                                ? 'background-color: #F0FDF4; border-left-color: #16A34A;'
                                                                : 'background-color: #FFFBEB; border-left-color: #D97706;') }}">
                                                        <p class="text-[11px] font-bold uppercase tracking-wider {{ $isRevDoc ? 'text-[#900C0C]' : ($isValidDoc ? 'text-emerald-800' : 'text-amber-800') }}">
                                                            {{ $isRevDoc ? 'Catatan Revisi dari Admin:' : 'Catatan Verifikasi Admin:' }}
                                                        </p>
                                                        <p class="text-xs sm:text-sm font-medium text-slate-800 leading-relaxed whitespace-pre-line">{{ $doc->admin_notes }}</p>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        </tr>
                        @foreach ($comp->criteria as $crit)
                            @php
                                $cScore = $breakdown['criteria_scores'][$crit->id] ?? null;
                            @endphp
                            <tr>
                                <td class="font-mono font-bold align-top" style="color: {{ $opTheme['dark'] }};">
                                    {{ $crit->code ?: $crit->sort_order }}
                                </td>
                                <td class="max-w-lg align-top">
                                    <p class="font-medium text-slate-800">{{ $crit->title }}</p>
                                </td>
                                <td class="text-center font-bold align-top">{{ isset($cScore['avg_rating']) ? number_format((float) $cScore['avg_rating'], 1) : '-' }}</td>
                                <td class="text-center font-mono align-top">{{ isset($cScore['weight']) ? number_format((float) $cScore['weight'], 2) : '-' }}</td>
                                <td class="text-right font-mono font-bold text-emerald-700 align-top">
                                    {{ isset($cScore['weighted_contribution']) ? number_format((float) $cScore['weighted_contribution'], 1).'%' : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection
