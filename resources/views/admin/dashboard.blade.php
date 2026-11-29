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
            'school_name' => $doc->operator->school_name ?? '-',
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
     class="space-y-10">

    <!-- 1. Split Hero Showcase with Floating Academic Artwork (Direct Leopold's Spezialkräuter Inspiration) -->
    <section class="editorial-hero grid grid-cols-1 lg:grid-cols-12 gap-0 border border-[#E8E4DC] relative overflow-hidden">
        <!-- Left Side: Editorial Typography & Actions -->
        <div class="lg:col-span-7 p-6 sm:p-10 lg:p-12 flex flex-col justify-between bg-white space-y-6 relative z-10">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                        <span class="w-2 h-2 rounded-full bg-[#00A2E9] animate-pulse"></span>
                        Pusat Kendali Administrasi
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>

                <h1 class="font-editorial text-3xl sm:text-4xl lg:text-5xl font-semibold text-[#0B2545] leading-[1.12] tracking-tight">
                    Sistem Pengarsipan &amp; Prediksi Akreditasi
                </h1>

                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-2xl">
                    Monitoring terpadu 6 satuan pendidikan Yayasan Putra Harapan (TPA, PAUD, TK, SD, SMP, SMA) berbasis pedoman resmi instrumen BAN-PDM dan kalkulasi Simple Additive Weighting (SAW).
                </p>
            </div>

            <!-- Action Buttons Styled with Institutional Palette -->
            <div class="pt-2">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.operators.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#E2DDD5] bg-[#FAF8F5] hover:bg-[#F3EFE9] text-[#0B2545] font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                        <svg class="w-3.5 h-3.5 text-[#00A2E9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Buat Akun Operator</span>
                    </a>

                    <a href="{{ route('admin.regulations.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0B2545] hover:bg-[#081D36] text-white font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                        <svg class="w-3.5 h-3.5 text-[#00A2E9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        <span>Upload Aturan BAN-PDM</span>
                    </a>

                    <a href="{{ route('admin.monitoring.index') }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl text-xs font-semibold text-[#00A2E9] hover:underline">
                        <span>Pantau Berkas Masuk</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Right Side: Bespoke Floating Academic Illustration & Emblem (Matching Leopold's Flower Cutout at 00:00-00:15) -->
        <div class="lg:col-span-5 bg-gradient-to-br from-[#FDFCFB] via-[#F7F4EF] to-[#EDE7DE] border-t lg:border-t-0 lg:border-l border-[#E8E4DC] p-6 sm:p-8 flex flex-col items-center justify-center relative overflow-hidden select-none min-h-[340px]">
            <!-- Subtle Radial Aura -->
            <div class="absolute inset-0 bg-radial from-[#00A2E9]/10 via-transparent to-transparent pointer-events-none animate-pulse-glow"></div>

            <!-- Floating Academic Artwork -->
            <div class="relative z-10 w-full flex flex-col items-center justify-center text-center">
                <div class="relative group">
                    <img src="{{ asset('images/accreditation-hero.jpg') }}"
                         alt="Akreditasi BAN-PDM &amp; Yayasan Putra Harapan"
                         class="w-full max-w-[280px] sm:max-w-[340px] lg:max-w-[380px] object-contain drop-shadow-xl animate-float-slow transition-transform duration-500 group-hover:scale-105">
                </div>

                <!-- Floating Glassmorphic Telemetry Badge Overlapping Artwork -->
                <div class="mt-4 px-4 py-2.5 rounded-xl bg-white/90 backdrop-blur-md border border-[#E8E4DC] shadow-lg flex items-center gap-3 transition-transform hover:-translate-y-1 duration-200">
                    <div class="w-8 h-8 rounded-lg bg-white p-1 border border-[#E8E4DC] shadow-xs shrink-0 flex items-center justify-center">
                        <img src="{{ asset('images/logo-putra-harapan.png') }}"
                             alt="Logo"
                             class="w-full h-full object-contain">
                    </div>
                    <div class="text-left">
                        <p class="text-xs font-bold text-[#0B2545] leading-tight">Yayasan Putra Harapan</p>
                        <div class="flex items-center gap-2 text-[10px] text-slate-500 mt-0.5">
                            <span class="flex items-center gap-1 text-emerald-700 font-semibold">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                Terhubung
                            </span>
                            <span>&bull;</span>
                            <span class="font-mono text-[#00A2E9]">SAW &amp; SISPENA v2.0</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Interactive 6-Unit School Showcase Carousel (Directly Replicating Product Slider at 00:23-00:26 in Video!) -->
    <section class="editorial-hero border border-[#E8E4DC] overflow-hidden shadow-sm"
             x-data="{
                 currentUnit: 0,
                 units: [
                     { code: 'TPA', name: 'TPA Putra Harapan', scope: 'PAUD', grade: 'A (Unggul)', score: '89.6', docs: '85% Siap', color: '#D97706', desc: 'Taman Penitipan Anak dengan Standar Pengasuhan Kasih Sayang & Nutrisi Tumbuh Kembang Optimal.', npsn: '20206006', image: '{{ asset('images/units/tpa.jpg') }}', label: 'Taman Penitipan Anak' },
                     { code: 'PAUD', name: 'PAUD Putra Harapan', scope: 'PAUD', grade: 'A (Unggul)', score: '90.5', docs: '88% Siap', color: '#0D9488', desc: 'Pendidikan Anak Usia Dini Holistik Integratif berfokus pada Tumbuh Kembang Sehat & Ceria.', npsn: '20205005', image: '{{ asset('images/units/paud.jpg') }}', label: 'Pendidikan Anak Usia Dini' },
                     { code: 'TK', name: 'TK Putra Harapan', scope: 'PAUD', grade: 'A (Unggul)', score: '92.0', docs: '90% Siap', color: '#0284C7', desc: 'Stimulasi Perkembangan Motorik, Karakter Beriman, dan Lingkungan Bermain Ramah Anak.', npsn: '20204004', image: '{{ asset('images/units/tk.jpg') }}', label: 'Taman Kanak-Kanak' },
                     { code: 'SD', name: 'SD Putra Harapan', scope: 'DASMEN', grade: 'A (Unggul)', score: '93.4', docs: '100% Siap', color: '#DC2626', desc: 'Fokus penguatan Literasi, Numerasi, dan Pembelajaran Berdiferensiasi sesuai Kurikulum Merdeka.', npsn: '20201001', image: '{{ asset('images/units/sd.jpg') }}', label: 'Sekolah Dasar' },
                     { code: 'SMP', name: 'SMP Putra Harapan', scope: 'DASMEN', grade: 'A (Unggul)', score: '91.8', docs: '95% Siap', color: '#2563EB', desc: 'Pengembangan Laboratorium Sains, Kepemimpinan Siswa, serta Iklim Lingkungan Belajar yang Inklusif.', npsn: '20202002', image: '{{ asset('images/units/smp.jpg') }}', label: 'Sekolah Menengah Pertama' },
                     { code: 'SMA', name: 'SMA Putra Harapan', scope: 'DASMEN', grade: 'A (Unggul)', score: '94.2', docs: '98% Siap', color: '#4F46E5', desc: 'Kesiapan Riset Akademik, Prestasi Unggulan Nasional, dan Budaya Refleksi Pendidik Berkelanjutan.', npsn: '20203003', image: '{{ asset('images/units/sma.jpg') }}', label: 'Sekolah Menengah Atas' }
                 ],
                 timer: null,
                 startTimer() {
                     this.stopTimer();
                     this.timer = setInterval(() => {
                         // Loop bergeser TPA -> PAUD -> TK -> SD -> SMP -> SMA -> kembali ke TPA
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
            <!-- Left Side: Dark Deep Navy Showcase Card (Matching Video Dark Product Slider Panel) -->
            <div class="lg:col-span-7 bg-[#0B2545] text-white p-6 sm:p-10 flex flex-col justify-between space-y-6 relative overflow-hidden">
                <!-- Background Accent Glow -->
                <div class="absolute -top-24 -left-24 w-72 h-72 rounded-full bg-[#00A2E9]/15 blur-3xl pointer-events-none"></div>

                <div class="space-y-4 relative z-10">
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/10 border border-white/20 text-[#00A2E9]">
                            <span class="w-2 h-2 rounded-full transition-colors duration-300" :style="'background-color: ' + units[currentUnit].color"></span>
                            <span x-text="'Unit ' + units[currentUnit].code + ' • Akreditasi ' + units[currentUnit].scope"></span>
                        </span>
                        <div class="flex items-center gap-2 text-xs text-white/50 font-mono">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span x-text="'0' + (currentUnit + 1) + ' / 06'"></span>
                        </div>
                    </div>

                    <div class="transition-all duration-300">
                        <h2 class="font-editorial text-3xl sm:text-4xl font-bold tracking-tight text-white"
                            x-text="units[currentUnit].name"></h2>
                        <p class="text-xs text-cyan-300/80 font-medium mt-0.5" x-text="units[currentUnit].label"></p>
                    </div>

                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-xl min-h-[40px] transition-all duration-300"
                       x-text="units[currentUnit].desc"></p>

                    <!-- Dotted Leader Telemetry in Dark Panel -->
                    <div class="space-y-2.5 pt-2 text-xs max-w-md">
                        <div class="dotted-leader-row">
                            <span class="text-slate-400 font-medium shrink-0">Estimasi Predikat SAW</span>
                            <span class="dotted-leader border-white/20"></span>
                            <span class="font-bold text-amber-300 shrink-0" x-text="units[currentUnit].grade"></span>
                        </div>
                        <div class="dotted-leader-row">
                            <span class="text-slate-400 font-medium shrink-0">Kelengkapan Bukti Fisik</span>
                            <span class="dotted-leader border-white/20"></span>
                            <span class="font-bold text-emerald-400 shrink-0" x-text="units[currentUnit].docs"></span>
                        </div>
                        <div class="dotted-leader-row">
                            <span class="text-slate-400 font-medium shrink-0">Nomor Pokok Sekolah (NPSN)</span>
                            <span class="dotted-leader border-white/20"></span>
                            <span class="font-mono text-cyan-300 shrink-0" x-text="units[currentUnit].npsn"></span>
                        </div>
                    </div>
                </div>

                <!-- Interactive Clickable Slider Dashes (Pure Strip Navigation: TPA -> PAUD -> TK -> SD -> SMP -> SMA) -->
                <div class="space-y-3 pt-5 border-t border-white/10 relative z-10">
                    <!-- 6 Direct Clickable Dash Strips with Unit Badges -->
                    <div class="grid grid-cols-6 gap-2 sm:gap-3">
                        <template x-for="(u, idx) in units" :key="idx">
                            <button type="button"
                                    @click="selectUnit(idx)"
                                    :title="u.name + ' (Klik untuk berpindah)'"
                                    class="group flex flex-col items-center gap-1.5 focus:outline-none transition-all py-1 cursor-pointer">
                                <!-- Dash Line Bar -->
                                <div class="w-full h-2 rounded-full transition-all duration-300 relative overflow-hidden"
                                     :class="currentUnit === idx ? 'bg-[#00A2E9] shadow-md shadow-[#00A2E9]/40' : 'bg-white/20 hover:bg-white/40'">
                                    <div x-show="currentUnit === idx"
                                         class="absolute inset-0 bg-white/30 animate-pulse"></div>
                                </div>
                                <!-- Unit Name Label under Dash Line -->
                                <span class="text-[11px] font-bold tracking-wider transition-colors duration-200"
                                      :class="currentUnit === idx ? 'text-[#00A2E9]' : 'text-slate-400 group-hover:text-white'"
                                      x-text="u.code"></span>
                            </button>
                        </template>
                    </div>

                    <div class="flex items-center justify-end text-xs pt-1">
                        <a :href="'{{ route('admin.monitoring.index') }}?jenjang=' + units[currentUnit].code.toLowerCase()"
                           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#00A2E9] hover:bg-[#008ecf] text-[#0B2545] font-bold text-xs shadow-md transition hover:-translate-y-0.5">
                            <span x-text="'Buka Monitoring ' + units[currentUnit].code"></span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Side: Dynamic Unit School Showcase with Genuine Unit Imagery -->
            <div class="lg:col-span-5 bg-gradient-to-br from-[#FAF8F5] via-[#F4EFEA] to-[#EAE3D9] p-6 sm:p-8 flex flex-col items-center justify-center text-center space-y-4 border-t lg:border-t-0 lg:border-l border-[#E8E4DC] relative select-none">
                <!-- Aura Glow behind photo -->
                <div class="absolute inset-0 bg-radial from-white/60 via-transparent to-transparent pointer-events-none"></div>

                <div class="relative z-10 w-full max-w-[340px]">
                    <div class="bg-white rounded-2xl p-5 border border-[#E8E4DC] shadow-lg transition-all duration-500 hover:shadow-xl group">
                        <!-- Unit School Image Preview -->
                        <div class="w-full h-44 rounded-xl bg-gradient-to-b from-[#F9F7F4] to-[#F1ECE5] border border-[#EFECE6] p-4 flex items-center justify-center relative overflow-hidden">
                            <img :src="units[currentUnit].image"
                                 :alt="units[currentUnit].name"
                                 class="max-h-36 max-w-full object-contain drop-shadow-md transition-all duration-500 transform group-hover:scale-105">
                            
                            <!-- Unit Category Tag -->
                            <div class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-white/95 border border-[#E8E4DC] shadow-xs"
                                 :style="'color: ' + units[currentUnit].color"
                                 x-text="units[currentUnit].code">
                            </div>
                        </div>

                        <!-- Card Metadata -->
                        <div class="mt-4 text-center space-y-1">
                            <h3 class="font-editorial text-xl font-bold text-[#0B2545] transition-all"
                                x-text="units[currentUnit].name"></h3>
                            <p class="text-xs text-slate-500">
                                Satuan Pendidikan Resmi Yayasan Putra Harapan
                            </p>
                            <div class="pt-2 flex items-center justify-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]"
                                      x-text="'NPSN: ' + units[currentUnit].npsn"></span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                      x-text="'Predikat: ' + units[currentUnit].grade"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Subtle Caption -->
                    <div class="mt-3 text-center">
                        <p class="text-[11px] text-slate-400">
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
        <section class="bg-[#EBF8FD] border border-[#B9E3F8] rounded-2xl p-5 space-y-3 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#00A2E9] animate-pulse"></span>
                    <h2 class="text-xs font-bold text-[#0B2545] uppercase tracking-wider">
                        Notifikasi Pengajuan Berkas Operator ({{ $adminUnreadNotifs->count() }})
                    </h2>
                </div>
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-[#00A2E9] hover:underline cursor-pointer">
                        Tandai semua dibaca
                    </button>
                </form>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach ($adminUnreadNotifs as $notif)
                    <a href="{{ route('notifications.open', $notif->id) }}"
                       class="p-3.5 rounded-xl bg-white hover:bg-[#FAF8F5] border border-[#E8E4DC] flex items-start justify-between gap-3 transition hover:shadow-2xs">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ $notif->data['title'] ?? 'Berkas Baru' }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $notif->data['message'] ?? '' }}</p>
                        </div>
                        <span class="text-xs font-semibold text-[#00A2E9] shrink-0 whitespace-nowrap">Lihat &rarr;</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <!-- 3. Horizontal Segmented Slider Bar (Inspired by Video 00:23-00:26) -->
    <div class="bg-white border border-[#E8E4DC] rounded-xl p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-2xs">
        <div class="flex items-center gap-2 px-1">
            <span class="text-xs font-bold text-[#0B2545] uppercase tracking-wider">Fokus Satuan Pendidikan:</span>
            <span class="text-xs text-slate-600 font-medium" x-text="current.label"></span>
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

    <!-- 4. KPI Metric Cards Grid (Warm Paper Surface & Editorial Numbers) -->
    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Card 1: Akun Operator -->
        <div class="modern-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500">Akun Operator</p>
                    <h3 class="font-editorial text-3xl font-bold text-[#0B2545] mt-1" x-text="current.operators"></h3>
                    <p class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="current.label"></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#EBF8FD] text-[#00A2E9] flex items-center justify-center shrink-0 border border-[#B9E3F8]">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-[#F1ECE5] flex items-center justify-between text-xs">
                <span class="text-slate-400">Total terdaftar</span>
                <a href="{{ route('admin.operators.index') }}" class="font-semibold text-[#00A2E9] hover:underline">Kelola &rarr;</a>
            </div>
        </div>

        <!-- Card 2: Berkas Prediksi -->
        <div class="modern-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500">Dokumen Prediksi</p>
                    <h3 class="font-editorial text-3xl font-bold text-[#0B2545] mt-1" x-text="current.total_docs"></h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Khusus kalkulasi prediksi</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#FAF8F5] text-slate-600 flex items-center justify-center shrink-0 border border-[#E8E4DC]">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-[#F1ECE5] flex items-center justify-between text-[11px]">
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
                    <h3 class="font-editorial text-3xl font-bold text-[#0B2545] mt-1" x-text="current.avg_score > 0 ? current.avg_score : '-'"></h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Estimasi instrumen</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#FAF8F5] text-slate-600 flex items-center justify-center shrink-0 border border-[#E8E4DC]">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-[#F1ECE5] flex items-center justify-between text-xs">
                <span class="text-slate-400">Status evaluasi</span>
                <a href="{{ route('admin.monitoring.index') }}" class="font-semibold text-[#00A2E9] hover:underline">Pantau &rarr;</a>
            </div>
        </div>

        <!-- Card 4: Peraturan Penilaian -->
        <div class="modern-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500">Peraturan Aktif</p>
                    <h3 class="font-editorial text-3xl font-bold text-[#0B2545] mt-1">{{ $activeRegulationsCount }}</h3>
                    <p class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="current.regulation"></p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-[#FAF8F5] text-slate-600 flex items-center justify-center shrink-0 border border-[#E8E4DC]">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                </div>
            </div>
            <div class="mt-4 pt-3 border-t border-[#F1ECE5] flex items-center justify-between text-xs">
                <span class="text-slate-400">Total {{ $totalRegulationsCount }} aturan</span>
                <a href="{{ route('admin.regulations.index') }}" class="font-semibold text-[#00A2E9] hover:underline">Kelola &rarr;</a>
            </div>
        </div>
    </section>

    <!-- 5. Visual Analytics & Unit Readiness (Split Section with Dotted Leaders) -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <!-- Chart (lg:col-span-7) -->
        <div class="lg:col-span-7 modern-card p-5 sm:p-6 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="font-editorial text-xl font-bold text-[#0B2545]">Kesiapan &amp; Skor Prediksi Per Satuan Pendidikan</h2>
                    <p class="text-xs text-slate-500">Perbandingan rata-rata skor mandiri &amp; persentase kelengkapan berkas.</p>
                </div>
                <span class="text-[11px] font-semibold text-slate-600 bg-[#F7F4EF] px-2.5 py-1 rounded-md border border-[#E8E4DC]">
                    Grafik Ringkasan
                </span>
            </div>

            <div class="relative w-full h-64 sm:h-72 flex-1">
                <canvas id="jenjangPredictionChart"></canvas>
            </div>
        </div>

        <!-- Unit Readiness List with Dotted Leaders (lg:col-span-5) -->
        <div class="lg:col-span-5 modern-card p-5 sm:p-6 flex flex-col justify-between">
            <div class="mb-4">
                <h2 class="font-editorial text-xl font-bold text-[#0B2545]">Estimasi Predikat Akreditasi</h2>
                <p class="text-xs text-slate-500">Berdasarkan pedoman peraturan aktif masing-masing unit sekolah.</p>
            </div>

            <div class="space-y-3">
                @foreach ($jenjangSummaries as $key => $summary)
                    @php
                        $pct = $summary['completion_pct'];
                    @endphp
                    <a href="{{ route('admin.monitoring.index', ['jenjang' => $key]) }}"
                       @mouseenter="activeTab = '{{ $key }}'"
                       class="p-3.5 rounded-xl border border-[#E8E4DC] hover:border-[#D8D2C7] hover:bg-[#FAF8F5] transition flex items-center justify-between gap-3 group">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-xs text-[#0B2545] group-hover:text-[#00A2E9] transition-colors">{{ $summary['label'] }}</span>
                                <span class="px-1.5 py-0.2 rounded text-[10px] font-semibold border {{ $summary['scope_badge'] }}">
                                    {{ $summary['scope_label'] }}
                                </span>
                            </div>
                            <div class="dotted-leader-row mt-1 text-[11px] text-slate-500">
                                <span>{{ $summary['total_docs'] }} berkas &bull; Skor: <strong class="text-slate-800">{{ $summary['avg_score'] > 0 ? $summary['avg_score'] : '-' }}</strong></span>
                                <span class="dotted-leader"></span>
                                <span class="font-semibold text-slate-700">{{ $pct }}%</span>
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

    <!-- 6. Recent Documents Table (Editorial Warm Surface) -->
    <section class="modern-card overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-[#E8E4DC] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-[#F7F4EF]/70">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-editorial text-xl font-bold text-[#0B2545]">Dokumen Prediksi Masuk</h2>
                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-white text-slate-700 border border-[#E8E4DC]" x-text="current.label"></span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Berkas yang disiapkan operator untuk perhitungan prediksi akreditasi.</p>
            </div>
            <a href="{{ route('admin.monitoring.index') }}"
               class="text-xs font-semibold text-[#00A2E9] hover:underline shrink-0">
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
                                        <span class="font-semibold text-slate-800" x-text="doc.school_name"></span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-0.5" x-text="doc.operator_name"></p>
                                </td>
                                <td>
                                    <p class="font-semibold text-slate-900" x-text="doc.document_title"></p>
                                    <p class="text-[11px] text-slate-400 mt-0.5" x-text="'Indikator: ' + (doc.indicator_code || '-')"></p>
                                </td>
                                <td class="text-slate-600" x-text="doc.standard_component || '-'"></td>
                                <td class="text-center font-bold text-[#0B2545]" x-text="doc.self_score"></td>
                                <td class="text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold border" :class="doc.status_badge" x-text="doc.status_label"></span>
                                </td>
                                <td class="text-right">
                                    <a :href="doc.show_url" class="inline-flex items-center gap-1 text-xs font-semibold text-[#00A2E9] hover:underline">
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
                        backgroundColor: '#00A2E9',
                        borderRadius: 6,
                        barPercentage: 0.6,
                    },
                    {
                        label: '% Kelengkapan Dokumen',
                        data: '#0B2545',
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
                            color: '#475569',
                            boxWidth: 12,
                            boxHeight: 12,
                            useBorderRadius: true,
                            borderRadius: 3
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0B2545',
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
                        grid: { color: '#E8E4DC' },
                        ticks: { font: { family: "'Plus Jakarta Sans', sans-serif", size: 10 }, color: '#64748B' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '600' }, color: '#0B2545' }
                    }
                }
            }
        });
    });
</script>
@endpush
