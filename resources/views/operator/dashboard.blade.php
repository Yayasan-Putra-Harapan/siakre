@extends('layouts.operator')

@section('title', 'Dashboard ' . ($operator->jenjang?->label() ?? 'SD') . ' - SIAKRE')
@section('page_title', 'Dashboard')

@php
    $opJenjang = $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opTheme = $opJenjang->themeColors();
    $opLogo = $opJenjang->logoPath();
    $opSchoolName = $operator->school_name ?: ($opJenjang->label().' Putra Harapan');
    $isSd = $opJenjang === \App\Enums\Jenjang::Sd;

    $hour = (int) date('H');
    $greeting = $hour < 11 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 19 ? 'Selamat Sore' : 'Selamat Malam'));

    $totalDocs = max(0, (int) ($docsStats['total'] ?? 0));
    $validDocs = max(0, (int) ($docsStats['valid'] ?? 0));
    $pendingDocs = max(0, (int) ($docsStats['pending'] ?? 0));
    $revisiDocsCount = max(0, (int) ($docsStats['revisi'] ?? 0));

    $latestScore = $latestCalculated ? min(100, max(0, (float) $latestCalculated->final_score)) : null;
    $latestScoreFormatted = $latestScore !== null ? number_format($latestScore, 1).'%' : '-';
@endphp

@section('content')
<div x-data="{ feedTab: 'docs' }" class="space-y-6">

    <!-- 1. Clean Top Header Card -->
    <section class="thunderbird-card p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-white p-1.5 border border-slate-200 shadow-2xs shrink-0 flex items-center justify-center">
                <img src="{{ $opLogo }}" alt="Logo {{ $opJenjang->label() }}" class="w-full h-full object-contain rounded-lg">
            </div>
            <div class="space-y-1">
                <p class="text-xs font-bold uppercase tracking-wider" style="color: {{ $opTheme['dark'] }};">
                    {{ $greeting }} &bull; {{ $opSchoolName }}
                </p>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Portal Akreditasi {{ $opJenjang->label() }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Simpan dokumen sekolah dan hitung perkiraan nilai akreditasi dengan mudah.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('operator.predictions.index') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-white font-bold text-xs sm:text-sm shadow-sm transition hover:opacity-95"
               style="background-color: {{ $opTheme['primary'] }};">
                <span>Mulai Simulasi Nilai</span>
                <span>&rarr;</span>
            </a>

            <a href="{{ route('operator.drive.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border bg-white font-semibold text-xs sm:text-sm transition hover:bg-[#FFF0F0]"
               style="border-color: {{ $opTheme['soft_border'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};">
                <span>Buka Drive Sekolah</span>
            </a>
        </div>
    </section>

    <!-- 2. Clear 4-Step Workflow Guide ("Alur Kerja Dari Awal Sampai Akhir") -->
    <section class="thunderbird-card p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Alur Kerja Sistem</h2>
                <p class="text-xs text-slate-500">Ikuti 4 langkah berurutan berikut untuk menyelesaikan pengisian akreditasi:</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <!-- Step 1 -->
            <a href="{{ route('operator.drive.index') }}"
               class="p-4 rounded-2xl border border-slate-200 hover:border-[#FFC1C1] bg-white hover:bg-[#FFF0F0]/40 transition group flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white"
                         style="background-color: {{ $opTheme['primary'] }};">
                        1
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Simpan File di Drive</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Kumpulkan dokumen bukti sekolah ke folder pribadi Anda.
                    </p>
                </div>
                <span class="text-xs font-bold inline-flex items-center gap-1" style="color: {{ $opTheme['mid'] }};">
                    Buka Drive &rarr;
                </span>
            </a>

            <!-- Step 2 -->
            <a href="{{ route('operator.predictions.index') }}"
               class="p-4 rounded-2xl border border-slate-200 hover:border-[#FFC1C1] bg-white hover:bg-[#FFF0F0]/40 transition group flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white"
                         style="background-color: {{ $opTheme['mid'] }};">
                        2
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Mulai &amp; Upload Dokumen</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Buat simulasi baru lalu pilih atau unggah dokumen di tiap komponen.
                    </p>
                </div>
                <span class="text-xs font-bold inline-flex items-center gap-1" style="color: {{ $opTheme['mid'] }};">
                    Mulai Simulasi &rarr;
                </span>
            </a>

            <!-- Step 3 -->
            <div class="p-4 rounded-2xl border border-slate-200 bg-white flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white"
                         style="background-color: {{ $opTheme['dark'] }};">
                        3
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Isi Pertanyaan Nilai 1&ndash;4</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Jawab seluruh pertanyaan penilaian (1 Kurang hingga 4 Sangat Baik).
                    </p>
                </div>
                <span class="text-xs font-semibold text-slate-400">Otomatis setelah upload</span>
            </div>

            <!-- Step 4 -->
            <a href="{{ route('operator.predictions.history') }}"
               class="p-4 rounded-2xl border border-slate-200 hover:border-[#FFC1C1] bg-white hover:bg-[#FFF0F0]/40 transition group flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white"
                         style="background-color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};">
                        4
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Cek Skor &amp; Revisi Admin</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Hasil nilai langsung keluar. Perbaiki dokumen jika ada catatan Admin.
                    </p>
                </div>
                <span class="text-xs font-bold inline-flex items-center gap-1" style="color: {{ $opTheme['mid'] }};">
                    Lihat Riwayat &rarr;
                </span>
            </a>
        </div>
    </section>

    <!-- Thunderbird Style Alert Banner: Active Draft or Admin Revision -->
    @if ($revisionDocs->isNotEmpty())
        <div class="rounded-2xl px-4 sm:px-5 py-3.5 border flex flex-col sm:flex-row sm:items-center justify-between gap-3"
             style="background-color: #FFF0F0; border-color: #FFC1C1;">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-full flex items-center justify-center text-white shrink-0 font-bold text-xs"
                      style="background-color: #FC0606;">
                    !
                </span>
                <p class="text-xs sm:text-sm font-bold" style="color: #900C0C;">
                    Ada {{ $revisionDocs->count() }} dokumen perlu diperbaiki sesuai catatan Admin.
                </p>
            </div>
            @php $firstRev = $revisionDocs->first(); @endphp
            @if ($firstRev?->prediction_id && $firstRev?->component)
                <a href="{{ route('operator.predictions.documents', ['prediction' => $firstRev->prediction_id, 'component' => $firstRev->component->sort_order]) }}"
                   class="px-3.5 py-1.5 rounded-xl text-white text-xs font-bold shrink-0 text-center"
                   style="background-color: #FC0606;">
                    Perbaiki Sekarang &rarr;
                </a>
            @endif
        </div>
    @elseif ($activeDraft)
        <div class="rounded-2xl px-4 sm:px-5 py-3.5 border flex flex-col sm:flex-row sm:items-center justify-between gap-3"
             style="background-color: {{ $opTheme['light'] }}; border-color: {{ $opTheme['soft_border'] }};">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-full flex items-center justify-center text-white shrink-0 text-xs font-bold"
                      style="background-color: {{ $opTheme['mid'] }};">
                    &bull;
                </span>
                <p class="text-xs sm:text-sm font-bold" style="color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};">
                    Simulasi "{{ $activeDraft->title }}" belum selesai (Komponen {{ $activeDraft->current_component_order }}).
                </p>
            </div>
            <a href="{{ $activeDraft->current_step === 'questions'
                    ? route('operator.predictions.questions', ['prediction' => $activeDraft, 'component' => $activeDraft->current_component_order])
                    : route('operator.predictions.documents', ['prediction' => $activeDraft, 'component' => $activeDraft->current_component_order]) }}"
               class="px-3.5 py-1.5 rounded-xl text-white text-xs font-bold shrink-0 text-center"
               style="background-color: {{ $opTheme['primary'] }};">
                Lanjutkan &rarr;
            </a>
        </div>
    @endif

    <!-- 3. Summary & Activity Area (Inspired Directly by Thunderbird Pinterest Layout) -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Column (lg:col-span-5): Gradient Featured Score Card + 3 Compact Counters -->
        <div class="lg:col-span-5 space-y-4">
            <!-- Thunderbird Featured Gradient Card -->
            <div class="rounded-2xl p-6 sm:p-7 shadow-md flex flex-col justify-between min-h-[200px] text-white"
                 style="{{ $isSd ? 'background: linear-gradient(135deg, #FF5959 0%, #FF2626 48%, #DB0000 100%);' : 'background: linear-gradient(135deg, '.$opTheme['primary'].' 0%, '.$opTheme['dark'].' 100%);' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-white/90">Skor Simulasi Terakhir</span>
                    @if ($latestCalculated)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/20 text-white backdrop-blur-xs">
                            {{ $latestCalculated->predicted_grade }}
                        </span>
                    @endif
                </div>

                <div class="py-3">
                    <div class="text-4xl sm:text-5xl font-extrabold tracking-tight leading-none">
                        {{ $latestScoreFormatted }}
                    </div>
                    <p class="text-xs sm:text-sm text-white/90 mt-2">
                        @if ($latestCalculated)
                            {{ $latestCalculated->title }} &bull; {{ $latestCalculated->calculated_at?->translatedFormat('d M Y') }}
                        @else
                            Belum ada nilai. Klik "Mulai Simulasi Nilai" untuk menghitung skor sekolah.
                        @endif
                    </p>
                </div>

                <div class="pt-2">
                    @if ($latestCalculated)
                        <a href="{{ route('operator.predictions.show', $latestCalculated) }}"
                           class="inline-flex items-center gap-1.5 text-xs font-bold text-white hover:underline">
                            <span>Buka Rincian Hasil &amp; Saran</span>
                            <span>&rarr;</span>
                        </a>
                    @else
                        <a href="{{ route('operator.predictions.index') }}"
                           class="inline-flex items-center gap-1.5 text-xs font-bold text-white hover:underline">
                            <span>Buat Simulasi Pertama</span>
                            <span>&rarr;</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- 3 Crisp Stat Tiles -->
            <div class="grid grid-cols-3 gap-3">
                <a href="{{ route('operator.drive.index') }}" class="thunderbird-card p-4 text-center space-y-1">
                    <span class="block text-xl sm:text-2xl font-extrabold text-slate-900">{{ $filesCount }}</span>
                    <span class="block text-[11px] font-medium text-slate-500">File di Drive</span>
                </a>
                <a href="{{ route('operator.predictions.history') }}" class="thunderbird-card p-4 text-center space-y-1">
                    <span class="block text-xl sm:text-2xl font-extrabold text-emerald-600">{{ $validDocs }}/{{ $totalDocs }}</span>
                    <span class="block text-[11px] font-medium text-slate-500">Berkas ACC</span>
                </a>
                <a href="{{ route('operator.predictions.history') }}" class="thunderbird-card p-4 text-center space-y-1">
                    <span class="block text-xl sm:text-2xl font-extrabold" style="color: {{ $opTheme['dark'] }};">{{ $predictionsCount }}</span>
                    <span class="block text-[11px] font-medium text-slate-500">Total Riwayat</span>
                </a>
            </div>
        </div>

        <!-- Right Column (lg:col-span-7): Clean Task-Style Documents & Notifications Panel -->
        <div class="lg:col-span-7 thunderbird-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Aktivitas Terbaru</h2>

                <div class="inline-flex items-center gap-1 bg-slate-100 p-1 rounded-xl">
                    <button type="button"
                            @click="feedTab = 'docs'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer"
                            :class="feedTab === 'docs' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800'">
                        Dokumen ({{ $recentDocs->count() }})
                    </button>
                    <button type="button"
                            @click="feedTab = 'notifs'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer"
                            :class="feedTab === 'notifs' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-800'">
                        Notifikasi ({{ $notifications->count() }})
                    </button>
                </div>
            </div>

            <!-- Documents List (Clean Thunderbird Soft Cards with Left Accent Bar) -->
            <div x-show="feedTab === 'docs'" class="space-y-2.5">
                @forelse ($recentDocs->take(5) as $doc)
                    <div class="p-3.5 rounded-xl border-l-4 flex items-center justify-between gap-3 transition"
                         style="background-color: {{ $opTheme['light'] }}; border-left-color: {{ $opTheme['mid'] }};">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <p class="text-xs sm:text-sm font-bold truncate" style="color: {{ $opTheme['deep'] ?? '#0F172A' }};">
                                {{ $doc->document_title ?: $doc->file_name }}
                            </p>
                            <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-600">
                                <span class="font-semibold">{{ $doc->status->label() }}</span>
                                <span>&bull;</span>
                                <span class="truncate">{{ $doc->component?->name ?? ($doc->standard_component ?: 'Dokumen') }}</span>
                                <span>&bull;</span>
                                <span>{{ $doc->updated_at?->diffForHumans() }}</span>
                            </div>
                        </div>

                        @if ($doc->prediction_id)
                            <button type="button"
                                    @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                        'url' => route('operator.predictions.document-preview', ['prediction' => $doc->prediction_id, 'document' => $doc]),
                                        'name' => $doc->file_name,
                                        'extension' => strtolower($doc->file_extension ?? pathinfo($doc->file_name, PATHINFO_EXTENSION)),
                                    ]) }})"
                                    class="px-3 py-1.5 rounded-lg bg-white border text-xs font-bold transition cursor-pointer shrink-0 hover:bg-slate-50"
                                    style="border-color: {{ $opTheme['soft_border'] }}; color: {{ $opTheme['deep'] ?? '#0F172A' }};">
                                Pratinjau
                            </button>
                        @endif
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-slate-500">
                        Belum ada dokumen yang dikirim pada sesi simulasi.
                    </div>
                @endforelse
            </div>

            <!-- Notifications List -->
            <div x-show="feedTab === 'notifs'" style="display: none;" class="space-y-2.5">
                @forelse ($notifications as $notif)
                    @php
                        $nData = $notif->data ?? [];
                        $isUnread = $notif->read_at === null;
                    @endphp
                    <a href="{{ route('notifications.open', $notif->id) }}"
                       class="block p-3.5 rounded-xl border-l-4 transition"
                       style="background-color: {{ $isUnread ? ($opTheme['tint_100'] ?? '#FFDDDD') : '#F8FAFC' }}; border-left-color: {{ $isUnread ? $opTheme['mid'] : '#CBD5E1' }};">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">
                                    {{ $nData['title'] ?? 'Pemberitahuan' }}
                                </p>
                                <p class="text-[11px] text-slate-600 mt-0.5 line-clamp-1">
                                    {{ $nData['message'] ?? '' }}
                                </p>
                            </div>
                            <span class="text-[11px] text-slate-500 shrink-0">{{ $notif->created_at?->diffForHumans() }}</span>
                        </div>
                    </a>
                @empty
                    <div class="py-10 text-center text-xs text-slate-500">
                        Belum ada pemberitahuan terbaru dari Admin.
                    </div>
                @endforelse
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-400">{{ $foldersCount }} Folder di Drive</span>
                <a href="{{ route('operator.predictions.history') }}" class="font-bold hover:underline" style="color: {{ $opTheme['mid'] }};">
                    Lihat Semua Riwayat &rarr;
                </a>
            </div>
        </div>
    </section>

</div>
@endsection
