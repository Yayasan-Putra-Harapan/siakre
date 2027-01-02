@extends('layouts.operator')

@section('title', 'Dashboard ' . ($operator->jenjang?->label() ?? 'SD') . ' - SIAKRE')
@section('page_title', 'Dashboard')

@php
    $opUnit = $operator->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opUnitBadge = $opUnit?->displayCode() ?: $opJenjang->label();
    $opTheme = $opJenjang->themeColors();
    $opLogo = $opJenjang->logoPath();
    $opSchoolName = $operator->effectiveSchoolName();
    $isSd = $opJenjang === \App\Enums\Jenjang::Sd;

    $hour = (int) date('H');
    $greeting = $hour < 11 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 19 ? 'Selamat Sore' : 'Selamat Malam'));

    $totalDocs = max(0, (int) ($docsStats['total'] ?? 0));
    $validDocs = max(0, (int) ($docsStats['valid'] ?? 0));
    $pendingDocs = max(0, (int) ($docsStats['pending'] ?? 0));
    $revisiDocsCount = max(0, (int) ($docsStats['revisi'] ?? 0));

    $latestScore = $latestCalculated ? min(100, max(0, (float) $latestCalculated->final_score)) : null;
    $latestScoreFormatted = $latestScore !== null ? (string) round($latestScore) : '-';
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
                    Portal Akreditasi {{ $opUnitBadge }}
                </h1>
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
               class="op-hover-tile inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border bg-white font-semibold text-xs sm:text-sm transition"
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
            @php
                $opSteps = [
                    [
                        'num' => 1,
                        'done' => (bool) ($workflowSteps[1] ?? false),
                        'href' => route('operator.drive.index'),
                        'badge_bg' => $opTheme['primary'],
                        'title' => 'Simpan File di Drive',
                        'desc' => 'Kumpulkan dokumen bukti sekolah ke folder pribadi Anda.',
                        'cta' => 'Buka Drive &rarr;',
                    ],
                    [
                        'num' => 2,
                        'done' => (bool) ($workflowSteps[2] ?? false),
                        'href' => route('operator.predictions.index'),
                        'badge_bg' => $opTheme['mid'],
                        'title' => 'Mulai &amp; Upload Dokumen',
                        'desc' => 'Buat simulasi baru lalu pilih atau unggah dokumen di tiap komponen.',
                        'cta' => 'Mulai Simulasi &rarr;',
                    ],
                    [
                        'num' => 3,
                        'done' => (bool) ($workflowSteps[3] ?? false),
                        'href' => null,
                        'badge_bg' => $opTheme['dark'],
                        'title' => 'Isi Pertanyaan Nilai 1&ndash;4',
                        'desc' => 'Jawab seluruh pertanyaan penilaian (1 Kurang hingga 4 Sangat Baik).',
                        'cta' => 'Otomatis setelah upload',
                    ],
                    [
                        'num' => 4,
                        'done' => (bool) ($workflowSteps[4] ?? false),
                        'href' => route('operator.predictions.history'),
                        'badge_bg' => $opTheme['deep'] ?? $opTheme['dark'],
                        'title' => 'Cek Skor &amp; Revisi Admin',
                        'desc' => 'Hasil nilai langsung keluar. Perbaiki dokumen jika ada catatan Admin.',
                        'cta' => 'Lihat Riwayat &rarr;',
                    ],
                ];
            @endphp

            @foreach ($opSteps as $step)
                @php $tag = $step['href'] ? 'a' : 'div'; @endphp
                <{{ $tag }} @if ($step['href']) href="{{ $step['href'] }}" @endif
                   class="{{ $step['href'] ? 'op-hover-tile transition group' : '' }} p-4 rounded-2xl border flex flex-col justify-between space-y-3 {{ $step['done'] ? '' : 'border-slate-200 bg-white' }}"
                   @if ($step['done']) style="background-color: {{ $opTheme['light'] }}; border-color: {{ $opTheme['soft_border'] }};" @endif>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white {{ $step['done'] ? 'ring-4 ring-white/80 shadow-2xs' : '' }}"
                                 style="background-color: {{ $step['badge_bg'] }};">
                                {{ $step['num'] }}
                            </div>

                            @if ($step['done'])
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white border"
                                      style="color: {{ $opTheme['dark'] }}; border-color: {{ $opTheme['soft_border'] }};">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>Terpenuhi</span>
                                </span>
                            @endif
                        </div>
                        <h3 class="text-sm font-bold text-slate-900">{!! $step['title'] !!}</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            {{ $step['desc'] }}
                        </p>
                    </div>
                    @if ($step['href'])
                        <span class="text-xs font-bold inline-flex items-center gap-1"
                              style="color: {{ $step['done'] ? $opTheme['dark'] : $opTheme['mid'] }};">
                            {!! $step['cta'] !!}
                        </span>
                    @else
                        <span class="text-xs font-semibold {{ $step['done'] ? '' : 'text-slate-400' }}"
                              @if ($step['done']) style="color: {{ $opTheme['dark'] }};" @endif>
                            {{ $step['cta'] }}
                        </span>
                    @endif
                </{{ $tag }}>
            @endforeach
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
        @php
            $isActiveDraftOutdated = $activeDraft->isOutdatedDraft($activeRegulation ?? null, true);
        @endphp
        @if ($isActiveDraftOutdated)
            <div class="rounded-2xl px-4 sm:px-5 py-4 border flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                 style="background-color: #FFF0F0; border-color: #FFC1C1;">
                <div class="flex items-start gap-3">
                    <span class="w-7 h-7 rounded-full flex items-center justify-center text-white shrink-0 font-bold text-xs mt-0.5"
                          style="background-color: #FC0606;">
                        !
                    </span>
                    <div class="space-y-0.5">
                        <p class="text-xs sm:text-sm font-extrabold" style="color: #900C0C;">
                            Draft "{{ $activeDraft->title }}" memakai pedoman lama &amp; tidak dapat dilanjutkan.
                        </p>
                        <p class="text-xs font-medium text-rose-800/90 leading-relaxed">
                            Pedoman aktif telah diperbarui oleh Admin. Hapus draft lama ini lalu mulai simulasi menggunakan pedoman terbaru.
                        </p>
                    </div>
                </div>
                <form method="POST"
                      action="{{ route('operator.predictions.destroy', $activeDraft) }}"
                      data-confirm="Draft &quot;{{ $activeDraft->title }}&quot; masih menggunakan pedoman lama ({{ $activeDraft->regulation_title_snapshot ?: 'Pedoman Lama' }}) dan belum dikirim ke Admin. Hapus draft lama ini sekarang untuk mengganti ke simulasi dengan pedoman terbaru?"
                      data-confirm-title="Ganti ke Pedoman Baru &amp; Hapus Draft Lama"
                      data-confirm-button="Ya, Hapus &amp; Ganti Pedoman Baru"
                      data-confirm-variant="danger"
                      class="shrink-0">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="from_view" value="replace_outdated">
                    <button type="submit"
                            class="w-full sm:w-auto px-4 py-2 rounded-xl text-white text-xs font-bold shrink-0 text-center transition hover:opacity-95 cursor-pointer"
                            style="background-color: #DC2626;">
                        Hapus &amp; Ganti Pedoman Baru &rarr;
                    </button>
                </form>
            </div>
        @else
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
    @endif

    <!-- 3. Summary & Activity Area (Inspired Directly by Thunderbird Pinterest Layout) -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Column (lg:col-span-5): Gradient Featured Score Card + 3 Compact Counters -->
        <div class="lg:col-span-5 space-y-4">
            <!-- Featured Gradient Result Card -->
            <div class="rounded-2xl p-6 sm:p-7 shadow-md flex flex-col justify-between min-h-[200px] text-white"
                 style="background: {{ $opTheme['hero_gradient'] ?? 'linear-gradient(135deg, '.$opTheme['primary'].' 0%, '.$opTheme['dark'].' 100%)' }};">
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
