@extends('layouts.admin')

@section('title', 'Dashboard Administrator')
@section('page_title', 'Dashboard Utama')

@php
    $telemetryData = [
        'all' => [
            'label' => 'Semua Sekolah (TPA - SMA)',
            'operators' => $totalOperators,
            'active_operators' => $activeOperators,
            'total_docs' => $totalPredictionDocs,
            'valid_docs' => $validDocsCount,
            'pending_docs' => $pendingDocsCount,
            'revision_docs' => $revisionDocsCount,
            'avg_score' => count($jenjangSummaries) > 0
                ? round(collect($jenjangSummaries)->where('avg_score', '>', 0)->avg('avg_score') ?? 0, 1)
                : 0,
            'regulation' => $activeRegulationsCount . ' Peraturan Aktif',
        ],
    ];

    foreach ($jenjangSummaries as $key => $summary) {
        $telemetryData[$key] = [
            'label' => $summary['label'] . ' (Akreditasi ' . $summary['scope_label'] . ')',
            'operators' => $summary['operators_count'],
            'active_operators' => $summary['operators_count'],
            'total_docs' => $summary['total_docs'],
            'valid_docs' => $summary['valid_docs'],
            'pending_docs' => $summary['pending_docs'],
            'revision_docs' => $summary['revision_docs'],
            'avg_score' => $summary['avg_score'],
            'regulation' => $summary['active_regulation'] ?? 'Pedoman Standar Nasional',
        ];
    }

    $recentDocsPayload = $recentDocuments->map(function ($doc) {
        return [
            'id' => $doc->id,
            'jenjang' => $doc->jenjang->value,
            'jenjang_label' => $doc->jenjang->label(),
            'jenjang_badge' => $doc->jenjang->badgeClasses(),
            'school_name' => $doc->operator?->effectiveSchoolName() ?? '-',
            'operator_name' => $doc->operator->name ?? '-',
            'document_title' => $doc->document_title,
            'indicator_code' => $doc->indicator_code,
            'standard_component' => $doc->standard_component,
            'self_score' => $doc->self_score ? number_format($doc->self_score, 1) : '-',
            'status_label' => $doc->status->label(),
            'status_badge' => $doc->status->badgeClasses(),
            'created_human' => $doc->created_at->diffForHumans(),
            'show_url' => route('admin.monitoring.show', $doc),
        ];
    })->values();

    $unitMeta = [
        'tpa' => [
            'label' => 'Taman Penitipan Anak',
            'desc' => 'Taman Penitipan Anak dengan Standar Pengasuhan Kasih Sayang & Nutrisi Tumbuh Kembang Optimal.',
            'image' => asset('images/units/tpa.jpg'),
        ],
        'paud' => [
            'label' => 'Pendidikan Anak Usia Dini',
            'desc' => 'Pendidikan Anak Usia Dini Holistik Integratif berfokus pada Tumbuh Kembang Sehat & Ceria.',
            'image' => asset('images/units/paud.jpg'),
        ],
        'tk' => [
            'label' => 'Taman Kanak-Kanak',
            'desc' => 'Stimulasi Perkembangan Motorik, Karakter Beriman, dan Lingkungan Bermain Ramah Anak.',
            'image' => asset('images/units/tk.jpg'),
        ],
        'sd' => [
            'label' => 'Sekolah Dasar',
            'desc' => 'Fokus penguatan Literasi, Numerasi, dan Pembelajaran Berdiferensiasi sesuai Kurikulum Merdeka.',
            'image' => asset('images/units/sd.jpg'),
        ],
        'smp' => [
            'label' => 'Sekolah Menengah Pertama',
            'desc' => 'Pengembangan Laboratorium Sains, Kepemimpinan Siswa, serta Iklim Lingkungan Belajar yang Inklusif.',
            'image' => asset('images/units/smp.jpg'),
        ],
        'sma' => [
            'label' => 'Sekolah Menengah Atas',
            'desc' => 'Kesiapan Riset Akademik, Prestasi Unggulan Nasional, dan Budaya Refleksi Pendidik Berkelanjutan.',
            'image' => asset('images/units/sma.jpg'),
        ],
    ];

    $carouselUnits = collect($jenjangSummaries)->map(function (array $summary) use ($unitMeta): array {
        $key = $summary['key'];
        $meta = $unitMeta[$key] ?? [
            'label' => $summary['full_name'],
            'desc' => 'Unit pendidikan di bawah naungan Sistem Akreditasi Internal.',
            'image' => asset('images/logo-putra-harapan.png'),
        ];

        $latestTotal = $summary['latest_total_docs'] ?? $summary['total_docs'];
        $latestValid = $summary['latest_valid_docs'] ?? $summary['valid_docs'];
        $latestPct = $summary['latest_completion_pct'] ?? $summary['completion_pct'];

        $docsLabel = $latestTotal > 0
            ? $latestPct . '% Siap (' . $latestValid . '/' . $latestTotal . ' Valid)'
            : '0% (Belum Ada Berkas)';

        return [
            'code' => $summary['label'],
            'name' => $summary['full_name'],
            'scope' => $summary['scope_label'],
            'grade' => $summary['predicted_grade'],
            'has_simulation' => (bool) ($summary['has_simulation'] ?? false),
            'has_docs' => $latestTotal > 0,
            'score' => $summary['avg_score'] > 0 ? number_format((float) $summary['avg_score'], 1) : '-',
            'docs' => $docsLabel,
            'desc' => $meta['desc'],
            'npsn' => $summary['npsn'] ?? '-',
            'image' => $meta['image'],
            'label' => $meta['label'],
        ];
    })->values();
@endphp

@section('content')
<div x-data="{
        activeTab: 'all',
        telemetry: @js($telemetryData),
        recentDocs: @js($recentDocsPayload),
        get current() {
            return this.telemetry[this.activeTab] || this.telemetry.all;
        },
        get filteredDocs() {
            if (this.activeTab === 'all') {
                return this.recentDocs.slice(0, 6);
            }
            return this.recentDocs.filter(d => d.jenjang === this.activeTab).slice(0, 6);
        }
     }"
     class="space-y-8 sm:space-y-10">

    <!-- 1. Clean Full-Width Header Card (Pinterest Cobalt-Sapphire Identity) -->
    <section class="modern-card p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex items-start sm:items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-[#EEF4FF] p-1.5 border border-[#C9DCFE] shadow-2xs shrink-0 flex items-center justify-center">
                <img src="{{ asset('images/logo-putra-harapan.png') }}"
                     alt="Logo Yayasan Putra Harapan"
                     class="w-full h-full object-contain">
            </div>
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB] animate-pulse"></span>
                        Yayasan Putra Harapan &bull; Pusat Kendali Admin
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#051847] leading-tight tracking-tight">
                    Sistem Pengarsipan &amp; <span class="adm-text-gradient">Prediksi Akreditasi</span>
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 max-w-2xl leading-relaxed">
                    Kelola akun operator, pedoman BAN-PDM, dan pemeriksaan bukti akreditasi untuk 6 satuan pendidikan (TPA, PAUD, TK, SD, SMP, SMA).
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('admin.regulations.create') }}"
               class="btn-sheen inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs shadow-md shadow-[#2563EB]/25 transition hover:-translate-y-0.5 duration-200">
                <svg class="w-4 h-4 text-[#C9DCFE]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
                <span>Upload Aturan BAN-PDM</span>
            </a>

            <a href="{{ route('admin.operators.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#C9DCFE] bg-[#EEF4FF]/70 hover:bg-[#C9DCFE]/45 text-[#051847] font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                <svg class="w-4 h-4 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span>Buat Akun Operator</span>
            </a>

            <a href="{{ route('admin.monitoring.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold text-[#2563EB] hover:text-[#1B4CB8] hover:underline">
                <span>Pantau Berkas</span>
                <span>&rarr;</span>
            </a>
        </div>
    </section>

    <!-- Alur Penyelesaian Sistem untuk Administrator Yayasan -->
    <section class="modern-card p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-[#EDF2FC]">
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-[#051847] tracking-tight">Alur Penyelesaian Sistem</h2>
                <p class="text-xs text-slate-500">Ikuti 4 langkah berurutan berikut untuk mengelola akreditasi seluruh unit sekolah dari awal hingga selesai:</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-[#EEF4FF] border border-[#C9DCFE] text-[11px] font-bold text-[#1B4CB8]">
                Panduan Admin Yayasan
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <!-- Langkah 1 -->
            <a href="{{ route('admin.operators.index') }}"
               class="p-4 rounded-2xl border border-[#DCE5F6] hover:border-[#6091F4] bg-white hover:bg-[#EEF4FF]/50 transition group flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white bg-[#2563EB] shadow-2xs">
                        1
                    </div>
                    <h3 class="text-sm font-bold text-[#051847]">Siapkan Operator Sekolah</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Buat akun atau lakukan serah terima penanggung jawab (PJ) untuk unit TPA hingga SMA.
                    </p>
                </div>
                <span class="text-xs font-bold text-[#2563EB] inline-flex items-center gap-1 group-hover:underline">
                    Kelola Operator &rarr;
                </span>
            </a>

            <!-- Langkah 2 -->
            <a href="{{ route('admin.regulations.index') }}"
               class="p-4 rounded-2xl border border-[#DCE5F6] hover:border-[#6091F4] bg-white hover:bg-[#EEF4FF]/50 transition group flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white bg-[#1B4CB8] shadow-2xs">
                        2
                    </div>
                    <h3 class="text-sm font-bold text-[#051847]">Sahkan Pedoman BAN-PDM</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Upload instrumen BAN-PDM PAUD/DASMEN, atur bobot SAW, lalu aktifkan pedoman.
                    </p>
                </div>
                <span class="text-xs font-bold text-[#1B4CB8] inline-flex items-center gap-1 group-hover:underline">
                    Atur Pedoman &rarr;
                </span>
            </a>

            <!-- Langkah 3 -->
            <a href="{{ route('admin.monitoring.index') }}"
               class="p-4 rounded-2xl border border-[#DCE5F6] hover:border-[#6091F4] bg-white hover:bg-[#EEF4FF]/50 transition group flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white bg-[#0F327F] shadow-2xs">
                        3
                    </div>
                    <h3 class="text-sm font-bold text-[#051847]">Periksa &amp; Verifikasi Berkas</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Audit berkas yang dikirim sekolah, beri status Valid (ACC) atau catatan revisi.
                    </p>
                </div>
                <span class="text-xs font-bold text-[#0F327F] inline-flex items-center gap-1 group-hover:underline">
                    Pantau Berkas &rarr;
                </span>
            </a>

            <!-- Langkah 4 -->
            <a href="#analitik-kesiapan"
               class="p-4 rounded-2xl border border-[#DCE5F6] hover:border-[#6091F4] bg-white hover:bg-[#EEF4FF]/50 transition group flex flex-col justify-between space-y-3">
                <div class="space-y-2">
                    <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white bg-[#051847] shadow-2xs">
                        4
                    </div>
                    <h3 class="text-sm font-bold text-[#051847]">Pantau Kesiapan &amp; Predikat</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Pastikan kelengkapan 100% dan tinjau hasil prediksi nilai akreditasi seluruh unit.
                    </p>
                </div>
                <span class="text-xs font-bold text-[#051847] inline-flex items-center gap-1 group-hover:underline">
                    Lihat Ringkasan &darr;
                </span>
            </a>
        </div>
    </section>

    <!-- 2. Interactive 6-Unit School Showcase Carousel -->
    <section class="editorial-hero border border-[#DCE5F6] overflow-hidden"
             x-data="{
                 currentUnit: 0,
                 units: @js($carouselUnits),
                 timer: null,
                 startTimer() {
                     this.stopTimer();
                     this.timer = setInterval(() => {
                         this.currentUnit = (this.currentUnit + 1) % this.units.length;
                     }, 4000);
                 },
                 stopTimer() {
                     if (this.timer) {
                         clearInterval(this.timer);
                         this.timer = null;
                     }
                 },
                 selectUnit(idx) {
                     this.currentUnit = idx;
                     this.startTimer();
                 }
             }"
             x-init="startTimer()"
             @mouseenter="stopTimer()"
             @mouseleave="startTimer()">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-0">
            <!-- Left Side: Midnight Sapphire Showcase Card -->
            <div class="lg:col-span-7 hero-dark-side p-6 sm:p-10 flex flex-col justify-between space-y-6 relative overflow-hidden">
                <div class="absolute -top-24 -left-24 w-72 h-72 rounded-full bg-[#2563EB]/25 blur-3xl pointer-events-none"></div>

                <div class="space-y-4 relative z-10">
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/10 border border-[#B2CCFD]/30 text-[#C9DCFE]">
                            <span class="w-2 h-2 rounded-full bg-[#6091F4]"></span>
                            <span x-text="'Unit ' + units[currentUnit].code + ' • Akreditasi ' + units[currentUnit].scope"></span>
                        </span>
                        <div class="flex items-center gap-2 text-xs text-[#C9DCFE]/80 font-mono">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span x-text="String(currentUnit + 1).padStart(2, '0') + ' / ' + String(units.length).padStart(2, '0')"></span>
                        </div>
                    </div>

                    <div class="transition-all duration-300">
                        <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white"
                            x-text="units[currentUnit].name"></h2>
                        <p class="text-xs text-[#8DB2FA] font-semibold mt-1" x-text="units[currentUnit].label"></p>
                    </div>

                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-xl min-h-[40px] transition-all duration-300"
                       x-text="units[currentUnit].desc"></p>

                    <!-- Dotted Leader Telemetry in Dark Panel -->
                    <div class="space-y-2.5 pt-2 text-xs max-w-md">
                        <div class="dotted-leader-row">
                            <span class="text-[#C9DCFE]/75 font-medium shrink-0">Estimasi Predikat SAW</span>
                            <span class="dotted-leader border-[#8DB2FA]/30"></span>
                            <span class="font-bold shrink-0"
                                  :class="units[currentUnit].has_simulation ? 'text-[#C9DCFE]' : 'text-slate-400'"
                                  x-text="units[currentUnit].grade"></span>
                        </div>
                        <div class="dotted-leader-row">
                            <span class="text-[#C9DCFE]/75 font-medium shrink-0">Kelengkapan Bukti Fisik</span>
                            <span class="dotted-leader border-[#8DB2FA]/30"></span>
                            <span class="font-bold shrink-0"
                                  :class="units[currentUnit].has_docs ? 'text-emerald-300' : 'text-slate-400'"
                                  x-text="units[currentUnit].docs"></span>
                        </div>
                        <div class="dotted-leader-row">
                            <span class="text-[#C9DCFE]/75 font-medium shrink-0">Nomor Pokok Sekolah (NPSN)</span>
                            <span class="dotted-leader border-[#8DB2FA]/30"></span>
                            <span class="font-mono text-[#8DB2FA] shrink-0" x-text="units[currentUnit].npsn"></span>
                        </div>
                    </div>
                </div>

                <!-- Interactive Clickable Slider Dashes -->
                <div class="space-y-3 pt-5 border-t border-white/12 relative z-10">
                    <div class="grid grid-cols-6 gap-2 sm:gap-3">
                        <template x-for="(u, idx) in units" :key="idx">
                            <button type="button"
                                    @click="selectUnit(idx)"
                                    :title="u.name + ' (Klik untuk berpindah)'"
                                    class="group flex flex-col items-center gap-1.5 focus:outline-none transition-all py-1 cursor-pointer">
                                <div class="w-full h-2 rounded-full transition-all duration-300 relative overflow-hidden"
                                     :class="currentUnit === idx ? 'bg-[#6091F4] shadow-md shadow-[#6091F4]/50' : 'bg-white/20 hover:bg-white/40'">
                                    <div x-show="currentUnit === idx"
                                         class="absolute inset-0 bg-white/30 animate-pulse"></div>
                                </div>
                                <span class="text-[11px] font-bold tracking-wider transition-colors duration-200"
                                      :class="currentUnit === idx ? 'text-[#C9DCFE]' : 'text-slate-400 group-hover:text-white'"
                                      x-text="u.code"></span>
                            </button>
                        </template>
                    </div>

                    <div class="flex items-center justify-end text-xs pt-1">
                        <a :href="'{{ route('admin.monitoring.index') }}?jenjang=' + units[currentUnit].code.toLowerCase()"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-[#6091F4] text-white font-bold text-xs shadow-md shadow-[#01051A]/30 transition hover:-translate-y-0.5">
                            <span x-text="'Buka Monitoring ' + units[currentUnit].code"></span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Side: Soft Icy Blue Unit Showcase -->
            <div class="lg:col-span-5 adm-soft-mesh p-6 sm:p-8 flex flex-col items-center justify-center text-center space-y-4 border-t lg:border-t-0 lg:border-l border-[#DCE5F6] relative select-none">
                <div class="relative z-10 w-full max-w-[340px]">
                    <div class="bg-white rounded-2xl p-5 border border-[#DCE5F6] shadow-lg shadow-[#051847]/8 transition-all duration-500 hover:shadow-xl group">
                        <div class="w-full h-44 rounded-xl bg-gradient-to-b from-[#F5F8FE] to-[#EEF4FF] border border-[#DCE5F6] p-4 flex items-center justify-center relative overflow-hidden">
                            <img :src="units[currentUnit].image"
                                 :alt="units[currentUnit].name"
                                 class="max-h-36 max-w-full object-contain drop-shadow-md transition-all duration-500 transform group-hover:scale-105">

                            <div class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-white/95 border border-[#C9DCFE] shadow-2xs text-[#1B4CB8]"
                                 x-text="units[currentUnit].code">
                            </div>
                        </div>

                        <div class="mt-4 text-center space-y-1">
                            <h3 class="text-xl font-extrabold text-[#051847] tracking-tight transition-all"
                                x-text="units[currentUnit].name"></h3>
                            <p class="text-xs text-slate-500">
                                Satuan Pendidikan Resmi Yayasan Putra Harapan
                            </p>
                            <div class="pt-2 flex items-center justify-center gap-2">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]"
                                      x-text="'NPSN: ' + units[currentUnit].npsn"></span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border"
                                      :class="units[currentUnit].has_simulation ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                                      x-text="'Predikat: ' + units[currentUnit].grade"></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 text-center">
                        <p class="text-[11px] text-slate-500">
                            Unit berganti otomatis setiap 4 detik &bull; Klik garis untuk memilih langsung
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @php
        $authAdmin = auth()->user();
        if ($authAdmin) {
            \App\Services\NotificationSyncService::syncForUser($authAdmin);
        }
        $adminUnreadNotifs = $authAdmin?->unreadNotifications()->latest()->take(5)->get() ?? collect();
    @endphp

    @if ($adminUnreadNotifs->isNotEmpty())
        <section class="bg-[#EEF4FF] border border-[#B2CCFD] rounded-2xl p-5 space-y-3 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#2563EB] animate-pulse"></span>
                    <h2 class="text-xs font-bold text-[#051847] uppercase tracking-wider">
                        Notifikasi Pengajuan Berkas Operator ({{ $adminUnreadNotifs->count() }})
                    </h2>
                </div>
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-bold text-[#1B4CB8] hover:underline cursor-pointer">
                        Tandai semua dibaca
                    </button>
                </form>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach ($adminUnreadNotifs as $notif)
                    <a href="{{ route('notifications.open', $notif->id) }}"
                       class="p-3.5 rounded-xl bg-white hover:bg-[#F5F8FE] border border-[#DCE5F6] hover:border-[#6091F4] flex items-start justify-between gap-3 transition shadow-2xs">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-[#051847] truncate">{{ $notif->data['title'] ?? 'Berkas Baru' }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $notif->data['message'] ?? '' }}</p>
                        </div>
                        <span class="text-xs font-bold text-[#2563EB] shrink-0 whitespace-nowrap">Lihat &rarr;</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <!-- 3. Horizontal Segmented Slider Bar -->
    <div class="bg-white border border-[#DCE5F6] rounded-xl p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-2xs">
        <div class="flex items-center gap-2 px-1">
            <span class="text-xs font-bold text-[#051847] uppercase tracking-wider">Fokus Satuan Pendidikan:</span>
            <span class="text-xs text-[#1B4CB8] font-semibold" x-text="current.label"></span>
        </div>

        <div class="segmented-track overflow-x-auto no-scrollbar">
            <button type="button"
                    @click="activeTab = 'all'"
                    :class="activeTab === 'all' ? 'active' : ''"
                    class="segmented-item">
                Semua
            </button>
            @foreach ($jenjangSummaries as $key => $summary)
                <button type="button"
                        @click="activeTab = '{{ $key }}'"
                        :class="activeTab === '{{ $key }}' ? 'active' : ''"
                        class="segmented-item">
                    {{ $summary['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- 4. KPI Metric Cards Grid (Pinterest Cobalt & Sapphire Accents) -->
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Card 1: Akun Operator -->
        <div class="modern-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500">Akun Operator</p>
                    <h3 class="text-3xl font-extrabold text-[#051847] mt-1 tracking-tight" x-text="current.operators"></h3>
                    <p class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="current.label"></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#EEF4FF] text-[#2563EB] flex items-center justify-center shrink-0 border border-[#C9DCFE]">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-[#EDF2FC] flex items-center justify-between text-xs">
                <span class="text-slate-400">Total terdaftar</span>
                <a href="{{ route('admin.operators.index') }}" class="font-bold text-[#2563EB] hover:underline">Kelola &rarr;</a>
            </div>
        </div>

        <!-- Card 2: Berkas Prediksi -->
        <div class="modern-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500">Dokumen Prediksi</p>
                    <h3 class="text-3xl font-extrabold text-[#051847] mt-1 tracking-tight" x-text="current.total_docs"></h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Khusus kalkulasi prediksi</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#EEF4FF] text-[#1B4CB8] flex items-center justify-center shrink-0 border border-[#C9DCFE]">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-[#EDF2FC] flex items-center justify-between text-[11px]">
                <span class="text-emerald-700 font-semibold"><span x-text="current.valid_docs"></span> Valid</span>
                <span class="text-amber-700 font-semibold"><span x-text="current.pending_docs"></span> Menunggu</span>
                <span class="text-rose-700 font-semibold"><span x-text="current.revision_docs"></span> Revisi</span>
            </div>
        </div>

        <!-- Card 3: Rata-rata Skor Mandiri -->
        <div class="modern-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500">Rata-rata Skor Mandiri</p>
                    <h3 class="text-3xl font-extrabold text-[#051847] mt-1 tracking-tight" x-text="current.avg_score > 0 ? current.avg_score : '-'"></h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Estimasi instrumen</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#EEF4FF] text-[#0F327F] flex items-center justify-center shrink-0 border border-[#C9DCFE]">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-[#EDF2FC] flex items-center justify-between text-xs">
                <span class="text-slate-400">Status evaluasi</span>
                <a href="{{ route('admin.monitoring.index') }}" class="font-bold text-[#2563EB] hover:underline">Pantau &rarr;</a>
            </div>
        </div>

        <!-- Card 4: Peraturan Penilaian -->
        <div class="modern-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500">Peraturan Aktif</p>
                    <h3 class="text-3xl font-extrabold text-[#051847] mt-1 tracking-tight">{{ $activeRegulationsCount }}</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="current.regulation"></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#051847] text-[#C9DCFE] flex items-center justify-center shrink-0 border border-[#0F327F]">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-[#EDF2FC] flex items-center justify-between text-xs">
                <span class="text-slate-400">Total {{ $totalRegulationsCount }} aturan</span>
                <a href="{{ route('admin.regulations.index') }}" class="font-bold text-[#2563EB] hover:underline">Kelola &rarr;</a>
            </div>
        </div>
    </section>

    <!-- 5. Visual Analytics & Unit Readiness -->
    <section id="analitik-kesiapan" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <!-- Chart (lg:col-span-7) -->
        <div class="lg:col-span-7 modern-card p-5 sm:p-6 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#051847] tracking-tight">Kesiapan &amp; Skor Prediksi Per Satuan Pendidikan</h2>
                    <p class="text-xs text-slate-500">Perbandingan rata-rata skor mandiri &amp; persentase kelengkapan berkas.</p>
                </div>
                <span class="text-[11px] font-bold text-[#1B4CB8] bg-[#EEF4FF] px-2.5 py-1 rounded-lg border border-[#C9DCFE] shrink-0">
                    Grafik Ringkasan
                </span>
            </div>

            <div class="relative w-full h-64 sm:h-72 flex-1">
                <canvas id="jenjangPredictionChart"></canvas>
            </div>
        </div>

        <!-- Unit Readiness List (lg:col-span-5) -->
        <div class="lg:col-span-5 modern-card p-5 sm:p-6 flex flex-col justify-between">
            <div class="mb-4">
                <h2 class="text-lg sm:text-xl font-extrabold text-[#051847] tracking-tight">Estimasi Predikat Akreditasi</h2>
                <p class="text-xs text-slate-500">Berdasarkan pedoman peraturan aktif masing-masing unit sekolah.</p>
            </div>

            <div class="space-y-3">
                @foreach ($jenjangSummaries as $key => $summary)
                    @php
                        $pct = $summary['completion_pct'];
                    @endphp
                    <a href="{{ route('admin.monitoring.index', ['jenjang' => $key]) }}"
                       @mouseenter="activeTab = '{{ $key }}'"
                       class="p-3.5 rounded-xl border border-[#DCE5F6] hover:border-[#6091F4] hover:bg-[#EEF4FF]/70 transition flex items-center justify-between gap-3 group">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-xs text-[#051847] group-hover:text-[#2563EB] transition-colors">{{ $summary['label'] }}</span>
                                <span class="px-1.5 py-0.2 rounded text-[10px] font-semibold border {{ $summary['scope_badge'] }}">
                                    {{ $summary['scope_label'] }}
                                </span>
                            </div>
                            <div class="dotted-leader-row mt-1 text-[11px] text-slate-500">
                                <span>{{ $summary['total_docs'] }} berkas &bull; Skor: <strong class="text-[#051847]">{{ $summary['avg_score'] > 0 ? $summary['avg_score'] : '-' }}</strong></span>
                                <span class="dotted-leader"></span>
                                <span class="font-bold text-[#1B4CB8]">{{ $pct }}%</span>
                            </div>
                        </div>

                        <div class="shrink-0">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold border {{ $summary['grade_color'] }}">
                                {{ $summary['predicted_grade'] }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 6. Recent Documents Table -->
    <section class="modern-card overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-[#DCE5F6] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-[#EEF4FF]/70">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#051847] tracking-tight">Dokumen Prediksi Masuk</h2>
                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-white text-[#1B4CB8] border border-[#C9DCFE]" x-text="current.label"></span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Berkas yang disiapkan operator untuk perhitungan prediksi akreditasi.</p>
            </div>
            <a href="{{ route('admin.monitoring.index') }}"
               class="text-xs font-bold text-[#2563EB] hover:underline shrink-0">
                Lihat Semua Dokumen &rarr;
            </a>
        </div>

        <template x-if="filteredDocs.length === 0">
            <div class="p-8 text-center text-xs text-slate-500">
                Belum ada dokumen prediksi yang masuk pada filter ini.
            </div>
        </template>

        <template x-if="filteredDocs.length > 0">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Satuan Pendidikan</th>
                            <th>Judul Dokumen</th>
                            <th>Komponen SAW</th>
                            <th class="text-center">Skor Mandiri</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="doc in filteredDocs" :key="doc.id">
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold border" :class="doc.jenjang_badge" x-text="doc.jenjang_label"></span>
                                        <span class="font-semibold text-[#051847]" x-text="doc.school_name"></span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-0.5" x-text="doc.operator_name"></p>
                                </td>
                                <td>
                                    <p class="font-semibold text-[#051847]" x-text="doc.document_title"></p>
                                    <p class="text-[11px] text-slate-400 mt-0.5" x-text="'Indikator: ' + (doc.indicator_code || '-')"></p>
                                </td>
                                <td class="text-slate-600" x-text="doc.standard_component || '-'"></td>
                                <td class="text-center font-bold text-[#051847]" x-text="doc.self_score"></td>
                                <td class="text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold border" :class="doc.status_badge" x-text="doc.status_label"></span>
                                </td>
                                <td class="text-right">
                                    <a :href="doc.show_url" class="inline-flex items-center gap-1 text-xs font-bold text-[#2563EB] hover:underline">
                                        <span>Periksa</span>
                                        <span>&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>
    </section>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('jenjangPredictionChart');
        if (!ctx) return;

        const summaries = @json($jenjangSummaries);
        const labels = Object.values(summaries).map(s => s.label);
        const avgScores = Object.values(summaries).map(s => s.avg_score);
        const completionPcts = Object.values(summaries).map(s => s.completion_pct);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Rata-rata Skor Mandiri',
                        data: avgScores,
                        backgroundColor: '#2563EB',
                        borderRadius: 6,
                        barPercentage: 0.6,
                    },
                    {
                        label: '% Kelengkapan Dokumen',
                        data: completionPcts,
                        backgroundColor: '#051847',
                        borderRadius: 6,
                        barPercentage: 0.6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '600' },
                            color: '#0F327F',
                            boxWidth: 12,
                            boxHeight: 12,
                            useBorderRadius: true,
                            borderRadius: 3
                        }
                    },
                    tooltip: {
                        backgroundColor: '#01051A',
                        titleFont: { family: "'Plus Jakarta Sans', sans-serif", size: 12, weight: 'bold' },
                        bodyFont: { family: "'Plus Jakarta Sans', sans-serif", size: 11 },
                        padding: 10,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: '#DCE5F6' },
                        ticks: { font: { family: "'Plus Jakarta Sans', sans-serif", size: 10 }, color: '#64748B' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '600' }, color: '#051847' }
                    }
                }
            }
        });
    });
</script>
@endpush
