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
            'image' => asset('images/logo-paud-putra-harapan.png') . '?v=' . (@filemtime(public_path('images/logo-paud-putra-harapan.png')) ?: '2'),
        ],
        'paud' => [
            'label' => 'Pendidikan Anak Usia Dini',
            'desc' => 'Pendidikan Anak Usia Dini Holistik Integratif berfokus pada Tumbuh Kembang Sehat & Ceria.',
            'image' => asset('images/logo-paud-putra-harapan.png') . '?v=' . (@filemtime(public_path('images/logo-paud-putra-harapan.png')) ?: '2'),
        ],
        'tk' => [
            'label' => 'Taman Kanak-Kanak',
            'desc' => 'Stimulasi Perkembangan Motorik, Karakter Beriman, dan Lingkungan Bermain Ramah Anak.',
            'image' => asset('images/logo-paud-putra-harapan.png') . '?v=' . (@filemtime(public_path('images/logo-paud-putra-harapan.png')) ?: '2'),
        ],
        'sd' => [
            'label' => 'Sekolah Dasar',
            'desc' => 'Fokus penguatan Literasi, Numerasi, dan Pembelajaran Berdiferensiasi sesuai Kurikulum Merdeka.',
            'image' => asset('images/units/sd.jpg') . '?v=' . (@filemtime(public_path('images/units/sd.jpg')) ?: '1'),
        ],
        'smp' => [
            'label' => 'Sekolah Menengah Pertama',
            'desc' => 'Pengembangan Laboratorium Sains, Kepemimpinan Siswa, serta Iklim Lingkungan Belajar yang Inklusif.',
            'image' => asset('images/units/smp.jpg') . '?v=' . (@filemtime(public_path('images/units/smp.jpg')) ?: '1'),
        ],
        'sma' => [
            'label' => 'Sekolah Menengah Atas',
            'desc' => 'Kesiapan Riset Akademik, Prestasi Unggulan Nasional, dan Budaya Refleksi Pendidik Berkelanjutan.',
            'image' => asset('images/units/sma.jpg') . '?v=' . (@filemtime(public_path('images/units/sma.jpg')) ?: '1'),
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
        $isOutdated = (bool) ($summary['is_outdated_regulation'] ?? false);

        if ($isOutdated) {
            $docsLabel = 'Pedoman Baru (Simulasi Ulang)';
        } else {
            $docsLabel = $latestTotal > 0
                ? $latestPct . '% Siap (' . $latestValid . '/' . $latestTotal . ' Valid)'
                : '0% (Belum Ada Berkas)';
        }

        return [
            'code' => $summary['label'],
            'name' => $summary['full_name'],
            'scope' => $summary['scope_label'],
            'grade' => $summary['predicted_grade'],
            'has_simulation' => (bool) ($summary['has_simulation'] ?? false),
            'is_outdated' => $isOutdated,
            'has_docs' => ! $isOutdated && $latestTotal > 0,
            'score' => $summary['avg_score'] > 0 ? number_format((float) $summary['avg_score'], 1) : '-',
            'docs' => $docsLabel,
            'desc' => $meta['desc'],
            'npsn' => $summary['npsn'] ?? '-',
            'image' => $meta['image'],
            'label' => $meta['label'],
        ];
    })->values();

    $rankingUnits = collect($jenjangSummaries)
        ->map(function (array $summary): array {
            $hasSim = (bool) ($summary['has_simulation'] ?? false);
            $isOutdated = (bool) ($summary['is_outdated_regulation'] ?? false);
            $scoreExact = (float) ($summary['saw_score_exact'] ?? $summary['avg_score'] ?? 0);
            $latestTotal = (int) ($summary['latest_total_docs'] ?? $summary['total_docs'] ?? 0);
            $latestValid = (int) ($summary['latest_valid_docs'] ?? $summary['valid_docs'] ?? 0);
            $latestPending = (int) ($summary['latest_pending_docs'] ?? $summary['pending_docs'] ?? 0);
            $latestRevision = (int) ($summary['latest_revision_docs'] ?? $summary['revision_docs'] ?? 0);
            $latestPct = (int) ($summary['latest_completion_pct'] ?? $summary['completion_pct'] ?? 0);
            $scopeKey = $summary['scope_key'] ?? 'dasmen';
            $outdatedScore = $summary['outdated_score'] ?? null;

            return [
                'key' => $summary['key'],
                'sort_order' => (int) ($summary['sort_order'] ?? 99),
                'code' => $summary['label'],
                'full_name' => $summary['full_name'],
                'scope_key' => $scopeKey,
                'scope_label' => $summary['scope_label'],
                'scope_badge' => $scopeKey === 'paud'
                    ? 'bg-[#EEF4FF] text-[#2563EB] border-[#B2CCFD]'
                    : 'bg-[#E0F2FE] text-[#0369A1] border-[#BAE6FD]',
                'has_simulation' => $hasSim,
                'is_outdated' => $isOutdated,
                'outdated_reg_title' => $summary['outdated_regulation_title'] ?? 'Pedoman Lama',
                'outdated_score_display' => $outdatedScore !== null ? number_format((float) $outdatedScore, 1) . '%' : '-',
                'active_regulation' => $summary['active_regulation'] ?? null,
                'score_exact' => $scoreExact,
                'score_display' => $hasSim && $scoreExact > 0 ? number_format($scoreExact, 1) . '%' : '-',
                'bar_pct' => $hasSim ? (int) min(100, max(4, round($scoreExact))) : 0,
                'predicted_grade' => $summary['predicted_grade'],
                'grade_color' => $summary['grade_color'],
                'valid_docs' => $latestValid,
                'total_docs' => $latestTotal,
                'pending_docs' => $latestPending,
                'revision_docs' => $latestRevision,
                'completion_pct' => $latestPct,
                'calculated_human' => $summary['latest_calculated_human'] ?? null,
                'detail_url' => $summary['detail_url'] ?? route('admin.monitoring.index', ['jenjang' => $summary['key']]),
            ];
        })
        ->values()
        ->all();

    usort($rankingUnits, static function (array $a, array $b): int {
        if ($a['has_simulation'] !== $b['has_simulation']) {
            return $a['has_simulation'] ? -1 : 1;
        }
        if ($a['has_simulation']) {
            if (abs($a['score_exact'] - $b['score_exact']) > 0.0001) {
                return $b['score_exact'] <=> $a['score_exact'];
            }
            if ($a['completion_pct'] !== $b['completion_pct']) {
                return $b['completion_pct'] <=> $a['completion_pct'];
            }
            if ($a['valid_docs'] !== $b['valid_docs']) {
                return $b['valid_docs'] <=> $a['valid_docs'];
            }
        } elseif ($a['is_outdated'] !== $b['is_outdated']) {
            return $a['is_outdated'] ? -1 : 1;
        }

        return $a['sort_order'] <=> $b['sort_order'];
    });
@endphp

@section('content')
<div x-data="{
        activeTab: 'all',
        rankingScope: 'all',
        showRankingHelp: false,
        telemetry: @js($telemetryData),
        recentDocs: @js($recentDocsPayload),
        rankingPool: @js($rankingUnits),
        get current() {
            return this.telemetry[this.activeTab] || this.telemetry.all;
        },
        get filteredDocs() {
            if (this.activeTab === 'all') {
                return this.recentDocs.slice(0, 6);
            }
            return this.recentDocs.filter(d => d.jenjang === this.activeTab).slice(0, 6);
        },
        get rankedUnits() {
            const filtered = this.rankingScope === 'all'
                ? this.rankingPool
                : this.rankingPool.filter(u => u.scope_key === this.rankingScope);
            let simRank = 0;
            return filtered.map(u => ({
                ...u,
                rank: u.has_simulation ? (++simRank) : null,
            }));
        },
        get simulatedRankedUnits() {
            return this.rankedUnits.filter(u => u.has_simulation);
        },
        get outdatedRankedUnits() {
            return this.rankedUnits.filter(u => !u.has_simulation && u.is_outdated);
        },
        get unsimulatedRankedUnits() {
            return this.rankedUnits.filter(u => !u.has_simulation && !u.is_outdated);
        },
        get topReadyUnit() {
            return this.simulatedRankedUnits.length > 0 ? this.simulatedRankedUnits[0] : null;
        },
        get priorityAssistUnit() {
            const needFix = [...this.simulatedRankedUnits]
                .reverse()
                .find(u => u.revision_docs > 0 || u.completion_pct < 100 || u.score_exact < 81);
            if (needFix && (!this.topReadyUnit || needFix.key !== this.topReadyUnit.key || needFix.revision_docs > 0 || needFix.score_exact < 81)) {
                return needFix;
            }
            if (this.simulatedRankedUnits.length > 1) {
                return this.simulatedRankedUnits[this.simulatedRankedUnits.length - 1];
            }
            return null;
        },
        get scopeAvgSawDisplay() {
            if (this.simulatedRankedUnits.length === 0) return '-';
            const sum = this.simulatedRankedUnits.reduce((acc, u) => acc + u.score_exact, 0);
            return (sum / this.simulatedRankedUnits.length).toFixed(1) + '%';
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
            @php
                $adminSteps = [
                    [
                        'num' => 1,
                        'done' => (bool) ($workflowSteps[1] ?? false),
                        'href' => route('admin.operators.index'),
                        'badge_bg' => '#2563EB',
                        'link_color' => 'text-[#2563EB]',
                        'title' => 'Siapkan Operator Sekolah',
                        'desc' => 'Buat akun atau lakukan serah terima penanggung jawab (PJ) untuk unit TPA hingga SMA.',
                        'cta' => 'Kelola Operator &rarr;',
                    ],
                    [
                        'num' => 2,
                        'done' => (bool) ($workflowSteps[2] ?? false),
                        'href' => route('admin.regulations.index'),
                        'badge_bg' => '#1B4CB8',
                        'link_color' => 'text-[#1B4CB8]',
                        'title' => 'Sahkan Pedoman BAN-PDM',
                        'desc' => 'Upload instrumen BAN-PDM PAUD/DASMEN, atur bobot SAW, lalu aktifkan pedoman.',
                        'cta' => 'Atur Pedoman &rarr;',
                    ],
                    [
                        'num' => 3,
                        'done' => (bool) ($workflowSteps[3] ?? false),
                        'href' => route('admin.monitoring.index'),
                        'badge_bg' => '#0F327F',
                        'link_color' => 'text-[#0F327F]',
                        'title' => 'Periksa &amp; Verifikasi Berkas',
                        'desc' => 'Audit berkas yang dikirim sekolah, beri status Valid (ACC) atau catatan revisi.',
                        'cta' => 'Pantau Berkas &rarr;',
                    ],
                    [
                        'num' => 4,
                        'done' => (bool) ($workflowSteps[4] ?? false),
                        'href' => '#analitik-kesiapan',
                        'badge_bg' => '#051847',
                        'link_color' => 'text-[#051847]',
                        'title' => 'Pantau Kesiapan &amp; Predikat',
                        'desc' => 'Pastikan kelengkapan 100% dan tinjau hasil prediksi nilai akreditasi seluruh unit.',
                        'cta' => 'Lihat Ringkasan &darr;',
                    ],
                ];
            @endphp

            @foreach ($adminSteps as $step)
                <a href="{{ $step['href'] }}"
                   @if ($step['num'] === 4 && ! $step['done'] && ($workflowSteps[3] ?? false))
                       @click="fetch('{{ route('admin.workflow.step4') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' } }).catch(() => {})"
                   @endif
                   class="p-4 rounded-2xl border transition group flex flex-col justify-between space-y-3 {{ $step['done'] ? 'border-[#93B4FA] bg-[#EEF4FF]/70 hover:border-[#2563EB] hover:bg-[#EEF4FF]' : 'border-[#DCE5F6] hover:border-[#6091F4] bg-white hover:bg-[#EEF4FF]/50' }}">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="w-8 h-8 rounded-full font-extrabold text-xs flex items-center justify-center text-white shadow-2xs {{ $step['done'] ? 'ring-4 ring-[#C9DCFE]/80' : '' }}"
                                 style="background-color: {{ $step['badge_bg'] }};">
                                {{ $step['num'] }}
                            </div>

                            @if ($step['done'])
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#DCE8FE] text-[#1B4CB8] border border-[#B2CCFD]">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    <span>Terpenuhi</span>
                                </span>
                            @endif
                        </div>
                        <h3 class="text-sm font-bold text-[#051847]">{!! $step['title'] !!}</h3>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            {{ $step['desc'] }}
                        </p>
                    </div>
                    <span class="text-xs font-bold inline-flex items-center gap-1 group-hover:underline {{ $step['link_color'] }}">
                        {!! $step['cta'] !!}
                    </span>
                </a>
            @endforeach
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
                                  :class="units[currentUnit].has_simulation ? 'text-[#C9DCFE]' : (units[currentUnit].is_outdated ? 'text-amber-300' : 'text-slate-400')"
                                  x-text="units[currentUnit].grade"></span>
                        </div>
                        <div class="dotted-leader-row">
                            <span class="text-[#C9DCFE]/75 font-medium shrink-0">Kelengkapan Bukti Fisik</span>
                            <span class="dotted-leader border-[#8DB2FA]/30"></span>
                            <span class="font-bold shrink-0"
                                  :class="units[currentUnit].has_docs ? 'text-emerald-300' : (units[currentUnit].is_outdated ? 'text-amber-200' : 'text-slate-400')"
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
                                      :class="units[currentUnit].has_simulation
                                          ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                          : (units[currentUnit].is_outdated
                                              ? 'bg-amber-50 text-amber-700 border-amber-200'
                                              : 'bg-slate-100 text-slate-600 border-slate-200')"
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

    <!-- 5. SAW Readiness Ranking & Yayasan Priority Decision Panel -->
    <section id="analitik-kesiapan" class="scroll-mt-24 grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <!-- Left (lg:col-span-8): SAW Readiness Ranking List -->
        <div class="lg:col-span-8 modern-card p-5 sm:p-6 flex flex-col space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#EDF2FC]">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg sm:text-xl font-extrabold text-[#051847] tracking-tight">
                            Peringkat Persiapan Akreditasi Jenjang
                        </h2>
                        <button type="button"
                                @click="showRankingHelp = !showRankingHelp"
                                :aria-expanded="showRankingHelp.toString()"
                                title="Lihat dasar perankingan SAW"
                                class="inline-flex items-center justify-center w-5 h-5 rounded-full border text-[11px] font-extrabold transition cursor-pointer shrink-0"
                                :class="showRankingHelp
                                    ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-2xs'
                                    : 'bg-[#EEF4FF] text-[#1B4CB8] border-[#C9DCFE] hover:bg-[#C9DCFE]/70'">
                            ?
                        </button>
                    </div>
                </div>

                <!-- Equal-Scope Filter Pills (Semua | PAUD | DASMEN) -->
                <div class="inline-flex items-center p-1 rounded-xl bg-[#EEF4FF] border border-[#DCE5F6] self-start sm:self-auto shrink-0">
                    <button type="button"
                            @click="rankingScope = 'all'"
                            :class="rankingScope === 'all' ? 'bg-[#2563EB] text-white shadow-2xs' : 'text-[#1B4CB8] hover:text-[#051847]'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                        Semua
                    </button>
                    <button type="button"
                            @click="rankingScope = 'paud'"
                            :class="rankingScope === 'paud' ? 'bg-[#2563EB] text-white shadow-2xs' : 'text-[#1B4CB8] hover:text-[#051847]'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                        Setara PAUD
                    </button>
                    <button type="button"
                            @click="rankingScope = 'dasmen'"
                            :class="rankingScope === 'dasmen' ? 'bg-[#0284C7] text-white shadow-2xs' : 'text-[#0369A1] hover:text-[#051847]'"
                            class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                        Setara DASMEN
                    </button>
                </div>
            </div>

            <!-- Collapsible SAW Ranking Explanation -->
            <div x-show="showRankingHelp"
                 x-transition
                 @click.outside="showRankingHelp = false"
                 style="display: none;"
                 class="p-3.5 rounded-xl bg-[#F5F8FE] border border-[#C9DCFE] text-xs text-slate-700 space-y-1.5 shadow-2xs">
                <div class="flex items-center justify-between gap-2 pb-1 border-b border-[#DCE5F6]">
                    <span class="font-bold text-[#051847]">Dasar Perankingan Metode SAW</span>
                    <button type="button"
                            @click="showRankingHelp = false"
                            class="text-[11px] font-semibold text-slate-400 hover:text-slate-700 cursor-pointer">
                        Tutup &times;
                    </button>
                </div>
                <p class="text-slate-600 leading-relaxed">
                    Metode SAW mengurutkan alternatif jenjang dari nilai preferensi akhir (<code class="bg-white px-1 rounded border border-[#C9DCFE] font-mono text-[11px] text-[#051847]">V_i</code>) tertinggi ke terendah. Hanya simulasi yang memakai <strong>Pedoman Aktif saat ini</strong> yang masuk peringkat agar kriteria &amp; bobot tetap setara; simulasi pada pedoman lama otomatis ditandai <strong>Perlu Simulasi Ulang</strong>. Apabila terdapat skor yang sama, urutan ditentukan dari persentase berkas Valid (ACC).
                </p>
            </div>

            <!-- Ranked Alternatives List -->
            <div class="space-y-2.5 flex-1">
                <template x-for="unit in rankedUnits" :key="unit.key">
                    <a :href="unit.detail_url"
                       @mouseenter="activeTab = unit.key"
                       class="p-3.5 sm:p-4 rounded-xl border transition flex items-center justify-between gap-3.5 group"
                       :class="unit.rank === 1
                           ? 'border-[#93B4FA] bg-[#EEF4FF]/65 hover:border-[#2563EB] hover:bg-[#EEF4FF]'
                           : (unit.has_simulation
                               ? 'border-[#DCE5F6] bg-white hover:border-[#6091F4] hover:bg-[#F5F8FE]'
                               : (unit.is_outdated
                                   ? 'border-amber-200 bg-amber-50/35 hover:border-amber-300 hover:bg-amber-50/70'
                                   : 'border-slate-200/80 bg-slate-50/60 hover:border-[#C9DCFE] hover:bg-white'))">

                        <div class="flex items-center gap-3.5 min-w-0 flex-1">
                            <!-- Rank Badge -->
                            <div class="w-9 h-9 rounded-xl font-extrabold text-xs flex items-center justify-center shrink-0"
                                 :title="unit.is_outdated ? 'Perlu simulasi ulang menggunakan pedoman aktif terbaru' : ''"
                                 :class="unit.rank === 1
                                     ? 'bg-[#2563EB] text-white ring-4 ring-[#C9DCFE]/80 shadow-xs'
                                     : (unit.rank === 2
                                         ? 'bg-[#1B4CB8] text-white shadow-2xs'
                                         : (unit.rank === 3
                                             ? 'bg-[#0F327F] text-white shadow-2xs'
                                             : (unit.has_simulation
                                                 ? 'bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]'
                                                 : (unit.is_outdated
                                                     ? 'bg-amber-100 text-amber-700 border border-amber-200'
                                                     : 'bg-slate-200/70 text-slate-500'))))"
                                 x-text="unit.rank ? ('#' + unit.rank) : (unit.is_outdated ? '↻' : '—')">
                            </div>

                            <!-- Unit Info & Score Bar -->
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-extrabold text-xs sm:text-sm text-[#051847] group-hover:text-[#2563EB] transition-colors truncate"
                                          x-text="unit.full_name"></span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border"
                                          :class="unit.scope_badge"
                                          x-text="unit.scope_label"></span>
                                    <template x-if="unit.rank === 1">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#2563EB] text-white">
                                            Paling Siap
                                        </span>
                                    </template>
                                </div>

                                <!-- Horizontal Preference Bar -->
                                <div class="w-full bg-[#DCE5F6]/70 rounded-full h-1.5 overflow-hidden">
                                    <div class="h-1.5 rounded-full transition-all duration-500"
                                         :class="unit.rank === 1
                                             ? 'bg-gradient-to-r from-[#1B4CB8] to-[#2563EB]'
                                             : (unit.has_simulation ? 'bg-[#6091F4]' : (unit.is_outdated ? 'bg-amber-300' : 'bg-slate-300'))"
                                         :style="'width: ' + (unit.is_outdated ? 25 : unit.bar_pct) + '%'"></div>
                                </div>

                                <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-[11px] text-slate-500">
                                    <template x-if="unit.is_outdated">
                                        <span class="text-amber-800 font-medium"
                                              x-text="'Simulasi terakhir di pedoman lama (' + unit.outdated_reg_title + ', ' + unit.outdated_score_display + ') • belum memakai pedoman aktif'"></span>
                                    </template>

                                    <template x-if="!unit.is_outdated && unit.total_docs > 0">
                                        <span>
                                            Berkas Valid: <strong class="text-[#051847]" x-text="unit.valid_docs + '/' + unit.total_docs"></strong>
                                            (<span class="font-semibold text-[#1B4CB8]" x-text="unit.completion_pct + '%'"></span>)
                                        </span>
                                    </template>
                                    <template x-if="!unit.is_outdated && unit.total_docs === 0">
                                        <span class="text-slate-400">Belum ada berkas prediksi</span>
                                    </template>

                                    <template x-if="!unit.is_outdated && unit.revision_docs > 0">
                                        <span class="font-semibold text-rose-600" x-text="'• ' + unit.revision_docs + ' Perlu Revisi'"></span>
                                    </template>
                                    <template x-if="!unit.is_outdated && unit.calculated_human">
                                        <span class="text-slate-400" x-text="'• Simulasi ' + unit.calculated_human"></span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- Right Score & Grade -->
                        <div class="text-right shrink-0 space-y-1">
                            <div class="text-base sm:text-lg font-extrabold font-mono tracking-tight"
                                 :class="unit.has_simulation ? 'text-[#051847]' : 'text-slate-400'"
                                 x-text="unit.score_display"></div>
                            <div>
                                <span class="inline-block px-2.5 py-0.5 rounded-lg text-[11px] font-bold border"
                                      :class="unit.grade_color"
                                      x-text="unit.predicted_grade"></span>
                            </div>
                        </div>
                    </a>
                </template>
            </div>
        </div>

        <!-- Right (lg:col-span-4): Yayasan Decision & Priority Summary -->
        <div class="lg:col-span-4 modern-card p-5 sm:p-6 flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#051847] tracking-tight">Ringkasan Prioritas</h2>
                </div>

                <!-- Top Ready Highlight Card -->
                <div class="p-4 rounded-2xl bg-gradient-to-br from-[#051847] via-[#0F327F] to-[#1B4CB8] text-white space-y-2.5 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#C9DCFE]">Peringkat #1 Kesiapan</span>
                        <template x-if="topReadyUnit">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white/15 text-white border border-white/20"
                                  x-text="topReadyUnit.scope_label"></span>
                        </template>
                    </div>

                    <template x-if="topReadyUnit">
                        <div class="space-y-2">
                            <div>
                                <h3 class="text-lg font-extrabold tracking-tight" x-text="topReadyUnit.full_name"></h3>
                                <p class="text-xs text-[#C9DCFE] mt-0.5">
                                    Skor SAW <strong class="text-white font-mono" x-text="topReadyUnit.score_display"></strong>
                                    &bull; <span x-text="topReadyUnit.predicted_grade"></span>
                                </p>
                            </div>
                            <div class="pt-1 flex items-center justify-between text-xs border-t border-white/15">
                                <span class="text-[#C9DCFE]" x-text="topReadyUnit.valid_docs + '/' + topReadyUnit.total_docs + ' Berkas Valid'"></span>
                                <a :href="topReadyUnit.detail_url" class="font-bold text-white hover:underline">
                                    Tinjau &rarr;
                                </a>
                            </div>
                        </div>
                    </template>

                    <template x-if="!topReadyUnit">
                        <p class="text-xs text-[#C9DCFE] leading-relaxed py-1">
                            Belum ada jenjang pada lingkup ini yang mengirimkan hasil simulasi SAW.
                        </p>
                    </template>
                </div>

                <!-- Priority Mentoring / Attention Card -->
                <div class="p-4 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6] space-y-2.5">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-[#1B4CB8]">
                        Prioritas Pendampingan
                    </span>

                    <template x-if="priorityAssistUnit">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <a :href="priorityAssistUnit.detail_url"
                                   class="text-xs sm:text-sm font-extrabold text-[#051847] hover:text-[#2563EB] transition-colors"
                                   x-text="priorityAssistUnit.full_name"></a>
                                <span class="text-xs font-mono font-bold text-[#1B4CB8]" x-text="priorityAssistUnit.score_display"></span>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                <span x-show="priorityAssistUnit.revision_docs > 0"
                                      x-text="priorityAssistUnit.revision_docs + ' berkas perlu revisi operator. '"></span>
                                <span x-show="priorityAssistUnit.revision_docs === 0"
                                      x-text="'Kelengkapan berkas valid ' + priorityAssistUnit.completion_pct + '% (' + priorityAssistUnit.predicted_grade + ').'"></span>
                            </p>
                        </div>
                    </template>

                    <template x-if="outdatedRankedUnits.length > 0">
                        <div class="space-y-1.5" :class="priorityAssistUnit ? 'pt-2 border-t border-[#DCE5F6]' : ''">
                            <span class="block text-[11px] font-semibold text-amber-800">Perlu simulasi ulang (pedoman baru):</span>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="u in outdatedRankedUnits" :key="'outdated-' + u.key">
                                    <a :href="u.detail_url"
                                       class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition"
                                       x-text="u.code + ' • ' + u.outdated_score_display + ' (Lama)'"></a>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="unsimulatedRankedUnits.length > 0">
                        <div class="space-y-1.5" :class="(priorityAssistUnit || outdatedRankedUnits.length > 0) ? 'pt-2 border-t border-[#DCE5F6]' : ''">
                            <span class="block text-[11px] text-slate-500">Belum pernah simulasi SAW:</span>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="u in unsimulatedRankedUnits" :key="'unsim-' + u.key">
                                    <a :href="u.detail_url"
                                       class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-[#DCE5F6] hover:border-[#6091F4] hover:text-[#1B4CB8] transition"
                                       x-text="u.code"></a>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="!priorityAssistUnit && outdatedRankedUnits.length === 0 && unsimulatedRankedUnits.length === 0">
                        <p class="text-xs text-emerald-700 font-semibold">
                            Seluruh jenjang pada lingkup ini sudah simulasi di pedoman aktif dan seluruh berkas telah tervalidasi.
                        </p>
                    </template>
                </div>
            </div>

            <!-- Compact Scope Readiness Metrics -->
            <div class="pt-3 border-t border-[#EDF2FC] space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">Jenjang Sudah Simulasi</span>
                    <span class="font-bold text-[#051847]" x-text="simulatedRankedUnits.length + ' / ' + rankedUnits.length + ' Unit'"></span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">Rata-rata Skor SAW</span>
                    <span class="font-mono font-bold text-[#1B4CB8]" x-text="scopeAvgSawDisplay"></span>
                </div>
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
