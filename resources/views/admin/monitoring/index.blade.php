@extends('layouts.admin')

@section('title', 'Monitoring Dokumen Prediksi Akreditasi')
@section('page_title', 'Monitoring Dokumen')

@section('content')
    <div class="space-y-6">
        <!-- Editorial Hero Showcase: Audit Bukti Fisik & Verifikasi Berkas (Direct Leopold's Inspired Dynamic Visual) -->
        <section class="editorial-hero grid grid-cols-1 lg:grid-cols-12 gap-0 border border-[#E8E4DC] overflow-hidden shadow-sm">
            <!-- Left Side: Editorial Typography, Audit Progress & Actions -->
            <div class="lg:col-span-7 p-6 sm:p-8 lg:p-10 flex flex-col justify-between bg-white space-y-6 relative z-10">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                            <span class="w-2 h-2 rounded-full bg-[#00A2E9] animate-pulse"></span>
                            Konsol Audit Bukti Fisik &amp; SAW
                        </span>
                        <span class="text-xs text-slate-400 font-mono">{{ $statusCounts['total'] }} Total Berkas Prediksi</span>
                    </div>

                    <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-[#0B2545] leading-tight tracking-tight">
                        Monitoring &amp; Verifikasi Berkas Bukti Fisik
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-xl">
                        Pusat pemeriksaan bukti fisik akreditasi dari 6 satuan pendidikan Yayasan Putra Harapan. Hanya berkas yang berstatus <strong>Valid</strong> yang dikomputasi ke dalam matriks Simple Additive Weighting (SAW) untuk penentuan estimasi predikat akreditasi.
                    </p>

                    <!-- Real-Time Verification Progress Bar -->
                    @php
                        $validPercentage = $statusCounts['total'] > 0 ? round(($statusCounts['valid'] / $statusCounts['total']) * 100) : 0;
                    @endphp
                    <div class="p-3.5 rounded-xl bg-[#FAF8F5] border border-[#E8E4DC] max-w-lg space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-700">Tingkat Berkas Tervalidasi</span>
                            <span class="font-bold text-emerald-700">{{ $statusCounts['valid'] }} dari {{ $statusCounts['total'] }} Berkas ({{ $validPercentage }}%)</span>
                        </div>
                        <div class="w-full bg-[#E8E4DC] rounded-full h-2.5 overflow-hidden">
                            <div class="bg-gradient-to-r from-[#00A2E9] to-emerald-500 h-2.5 rounded-full transition-all duration-700"
                                 style="width: {{ $validPercentage }}%;"></div>
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.monitoring.index', ['status' => 'menunggu']) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0B2545] hover:bg-[#081D36] text-white font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                        <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                        <span>Prioritas: {{ $statusCounts['menunggu'] }} Berkas Menunggu Verifikasi</span>
                    </a>

                    <a href="{{ route('admin.monitoring.index', ['status' => 'revisi']) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#E2DDD5] bg-[#FAF8F5] hover:bg-[#F3EFE9] text-rose-700 font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                        <span>Lihat {{ $statusCounts['revisi'] }} Perlu Revisi &rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Right Side: Dynamic Verification Stamps & Digital Inspection Console -->
            <div class="lg:col-span-5 bg-gradient-to-br from-[#FDFCFB] via-[#F4EFE9] to-[#EBE4D8] border-t lg:border-t-0 lg:border-l border-[#E8E4DC] p-6 sm:p-8 flex flex-col items-center justify-center relative overflow-hidden select-none">
                <!-- Subtle Radial Aura -->
                <div class="absolute inset-0 bg-radial from-emerald-500/10 via-transparent to-transparent pointer-events-none animate-pulse-glow"></div>

                <div class="relative z-10 w-full max-w-sm space-y-4">
                    <!-- Audit Status Panel -->
                    <div class="bg-white/95 backdrop-blur-md rounded-2xl p-5 border border-[#E8E4DC] shadow-lg transition-all duration-300 hover:shadow-xl space-y-3">
                        <div class="flex items-center justify-between pb-3 border-b border-[#F1ECE5]">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span class="text-xs font-bold text-[#0B2545] tracking-wide uppercase">Status Stempel Audit</span>
                            </div>
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">
                                SAW Synchronized
                            </span>
                        </div>

                        <!-- Stamped Items Showcase -->
                        <div class="grid grid-cols-2 gap-3 py-1">
                            <!-- Valid Stamp Badge -->
                            <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 flex flex-col items-center justify-center text-center space-y-1 transition hover:bg-emerald-50">
                                <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center shadow-xs">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <p class="text-[11px] font-bold text-emerald-800 uppercase tracking-wider">Valid / ACC</p>
                                <span class="text-[10px] text-emerald-600 font-semibold">{{ $statusCounts['valid'] }} Berkas Lolos</span>
                            </div>

                            <!-- Revisi Stamp Badge -->
                            <div class="p-3 rounded-xl bg-rose-50/70 border border-rose-200 flex flex-col items-center justify-center text-center space-y-1 transition hover:bg-rose-50">
                                <div class="w-8 h-8 rounded-full bg-rose-600 text-white flex items-center justify-center shadow-xs">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>
                                <p class="text-[11px] font-bold text-rose-800 uppercase tracking-wider">Perlu Perbaikan</p>
                                <span class="text-[10px] text-rose-600 font-semibold">{{ $statusCounts['revisi'] }} Berkas Ditinjau</span>
                            </div>
                        </div>

                        <!-- Live Waiting Queue -->
                        <div class="p-2.5 rounded-xl bg-[#FAF8F5] border border-[#E8E4DC] flex items-center justify-between text-xs">
                            <span class="text-slate-600 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                Antrean Verifikasi:
                            </span>
                            <span class="font-bold text-amber-700 font-mono">{{ $statusCounts['menunggu'] }} Dokumen</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Status Summary Cards (Editorial Leopold's Warm Surface) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <a href="{{ route('admin.monitoring.index', array_merge(request()->except('status', 'page'), ['status' => 'semua'])) }}"
               class="modern-card p-4 sm:p-5 transition {{ !request('status') || request('status') === 'semua' ? 'border-[#00A2E9] ring-1 ring-[#00A2E9] bg-white' : 'hover:border-[#D8D2C7]' }}">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-slate-500">Total Berkas</p>
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <p class="font-editorial text-3xl font-bold text-[#0B2545] mt-1">{{ $statusCounts['total'] }}</p>
            </a>

            <a href="{{ route('admin.monitoring.index', array_merge(request()->except('status', 'page'), ['status' => 'menunggu'])) }}"
               class="modern-card p-4 sm:p-5 transition {{ request('status') === 'menunggu' ? 'border-amber-500 ring-1 ring-amber-500 bg-white' : 'hover:border-[#D8D2C7]' }}">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-amber-700">Menunggu Verifikasi</p>
                    <svg class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <p class="font-editorial text-3xl font-bold text-amber-700 mt-1">{{ $statusCounts['menunggu'] }}</p>
            </a>

            <a href="{{ route('admin.monitoring.index', array_merge(request()->except('status', 'page'), ['status' => 'valid'])) }}"
               class="modern-card p-4 sm:p-5 transition {{ request('status') === 'valid' ? 'border-emerald-600 ring-1 ring-emerald-600 bg-white' : 'hover:border-[#D8D2C7]' }}">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-emerald-700">Sesuai / Valid</p>
                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <p class="font-editorial text-3xl font-bold text-emerald-700 mt-1">{{ $statusCounts['valid'] }}</p>
            </a>

            <a href="{{ route('admin.monitoring.index', array_merge(request()->except('status', 'page'), ['status' => 'revisi'])) }}"
               class="modern-card p-4 sm:p-5 transition {{ request('status') === 'revisi' ? 'border-rose-500 ring-1 ring-rose-500 bg-white' : 'hover:border-[#D8D2C7]' }}">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold text-rose-700">Perlu Perbaikan</p>
                    <svg class="w-4 h-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <p class="font-editorial text-3xl font-bold text-rose-700 mt-1">{{ $statusCounts['revisi'] }}</p>
            </a>
        </div>

        <!-- Jenjang Segmented Slider Filter (Inspired by Video 00:23-00:26) -->
        <div class="bg-white border border-[#E8E4DC] rounded-xl p-2.5 flex items-center gap-1 overflow-x-auto no-scrollbar">
            <span class="text-xs font-bold text-[#0B2545] px-2 shrink-0 uppercase tracking-wider">Jenjang:</span>
            <div class="segmented-track overflow-x-auto no-scrollbar flex-1">
                <a href="{{ route('admin.monitoring.index', array_merge(request()->except('jenjang', 'page'), ['jenjang' => 'semua'])) }}"
                   class="segmented-item {{ !request('jenjang') || request('jenjang') === 'semua' ? 'active' : '' }}">
                    Semua Jenjang ({{ $statusCounts['total'] }})
                </a>
                @foreach ($jenjangOptions as $jenjang)
                    <a href="{{ route('admin.monitoring.index', array_merge(request()->except('jenjang', 'page'), ['jenjang' => $jenjang->value])) }}"
                       class="segmented-item {{ request('jenjang') === $jenjang->value ? 'active' : '' }}">
                        {{ $jenjang->label() }} ({{ $jenjangCounts[$jenjang->value] ?? 0 }})
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Search & Operator Filter Bar -->
        <div class="modern-card p-4">
            <form method="GET" action="{{ route('admin.monitoring.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                @if (request('jenjang'))
                    <input type="hidden" name="jenjang" value="{{ request('jenjang') }}">
                @endif
                @if (request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                @if (request('prediction_id'))
                    <input type="hidden" name="prediction_id" value="{{ request('prediction_id') }}">
                @endif

                <div class="lg:col-span-5">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Judul Dokumen / Indikator</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Nama dokumen, kode indikator, komponen..."
                               class="w-full pl-9 pr-3.5 py-2 rounded-lg border border-[#E2DDD5] bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10 transition">
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Filter Operator Sekolah</label>
                    <select name="operator_id"
                            class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] bg-white text-xs text-slate-900 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10 transition">
                        <option value="">Semua Operator Sekolah</option>
                        @foreach ($operators as $op)
                            <option value="{{ $op->id }}" @selected(request('operator_id') == $op->id)>
                                [{{ $op->jenjang?->label() }}] {{ $op->school_name }} &ndash; {{ $op->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3 flex items-end gap-2">
                    <button type="submit"
                            class="flex-1 py-2 px-3.5 rounded-lg bg-[#0B2545] hover:bg-[#081D36] text-white font-semibold text-xs shadow-2xs transition cursor-pointer">
                        Terapkan Filter
                    </button>
                    @if (request()->hasAny(['search', 'operator_id', 'jenjang', 'status', 'prediction_id']))
                        <a href="{{ route('admin.monitoring.index') }}"
                           class="py-2 px-3 rounded-lg border border-[#E2DDD5] bg-white hover:bg-[#FAF8F5] text-slate-600 text-xs font-semibold transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if (!empty($activePrediction))
            <!-- Direct Notification Scope Filter Banner -->
            <div class="p-4 rounded-xl bg-[#EBF8FD] border border-[#B9E3F8] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs shadow-2xs">
                <div class="flex items-center gap-3 text-[#0B2545]">
                    <div class="w-8 h-8 rounded-lg bg-white border border-[#B9E3F8] text-[#00A2E9] flex items-center justify-center shrink-0 shadow-2xs">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <div>
                        <p class="font-bold text-[#0B2545]">Menampilkan Berkas dari Notifikasi Sistem</p>
                        <p class="text-slate-600 mt-0.5">
                            Simulasi: <strong>{{ $activePrediction->title }}</strong> &bull; Satuan: <strong>{{ $activePrediction->operator?->school_name ?? '-' }}</strong> ({{ $documents->total() }} Berkas Terkait Notifikasi)
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.monitoring.index') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#B9E3F8] bg-white hover:bg-[#F3FAFE] font-semibold text-[#00A2E9] transition shrink-0">
                    <span>Lihat Semua Berkas</span>
                    <span>&times;</span>
                </a>
            </div>
        @endif

        <!-- Main Content Container with Tabs: Sesi Pengiriman per Tanggal & ID vs Semua Berkas Fisik -->
        <div x-data="{ viewTab: 'sessions' }" class="modern-card overflow-hidden">
            <!-- Segmented Header: Pilihan Mode Tampilan -->
            <div class="p-3.5 sm:p-4 bg-[#FAF8F5] border-b border-[#E8E4DC] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2">
                    <button type="button"
                            @click="viewTab = 'sessions'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer flex items-center gap-2"
                            :class="viewTab === 'sessions' ? 'bg-[#0B2545] text-white shadow-xs' : 'bg-white border border-[#E8E4DC] text-slate-700 hover:bg-[#FAF8F5]'">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>Sesi Pengiriman Satuan (per Tanggal &amp; ID)</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px]" :class="viewTab === 'sessions' ? 'bg-white/20 text-white' : 'bg-[#FAF8F5] text-slate-600'">
                            {{ $predictions->total() }}
                        </span>
                    </button>

                    <button type="button"
                            @click="viewTab = 'files'"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer flex items-center gap-2"
                            :class="viewTab === 'files' ? 'bg-[#0B2545] text-white shadow-xs' : 'bg-white border border-[#E8E4DC] text-slate-700 hover:bg-[#FAF8F5]'">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Rincian Semua Berkas Terlampir</span>
                        <span class="px-1.5 py-0.2 rounded-full text-[10px]" :class="viewTab === 'files' ? 'bg-white/20 text-white' : 'bg-[#FAF8F5] text-slate-600'">
                            {{ $documents->total() }}
                        </span>
                    </button>
                </div>

                <span class="text-xs text-slate-500 font-mono">
                    Diurutkan dari Terbaru &rarr; Terlama
                </span>
            </div>

            <!-- TAB 1: Sesi Pengiriman Satuan Pendidikan per Tanggal & ID (Tampilan Utama yang Diminta User) -->
            <div x-show="viewTab === 'sessions'">
                @if ($predictions->isEmpty())
                    <x-admin.empty-state
                        title="Tidak ada sesi pengiriman ditemukan"
                        description="Belum ada riwayat pengiriman berkas akreditasi yang cocok dengan filter yang dipilih.">
                        <x-slot:icon>
                            <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </x-slot:icon>
                    </x-admin.empty-state>
                @else
                    <!-- Desktop Table Sesi Pengiriman -->
                    <div class="hidden lg:block overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="w-16">ID Sesi</th>
                                    <th>Tanggal Pengiriman</th>
                                    <th>Satuan Pendidikan &amp; Operator</th>
                                    <th>Sesi Prediksi &amp; Acuan BAN-PDM</th>
                                    <th class="text-center">Berkas Terlampir</th>
                                    <th class="text-center">Skor Mandiri</th>
                                    <th>Status Verifikasi</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($predictions as $pred)
                                    @php
                                        $subDate = $pred->submitted_to_admin_at ?? $pred->created_at;
                                        $badge = $pred->adminSyncBadge();
                                        $docCount = $pred->documents_count ?? $pred->documents->count();
                                        $validCount = $pred->documents->where('status', \App\Enums\DocumentStatus::Valid)->count();
                                        $revisiCount = $pred->documents->where('status', \App\Enums\DocumentStatus::Revisi)->count();
                                        $menungguCount = $pred->documents->where('status', \App\Enums\DocumentStatus::Menunggu)->count();
                                    @endphp
                                    <tr class="hover:bg-[#FAF8F5]/80 transition group">
                                        <td class="font-mono font-bold text-[#0B2545] align-top">
                                            #{{ $pred->id }}
                                        </td>
                                        <td class="align-top">
                                            <p class="font-bold text-slate-900 leading-tight">
                                                {{ $subDate->translatedFormat('d M Y') }}
                                            </p>
                                            <p class="text-[11px] text-slate-400 mt-0.5 font-mono">
                                                pukul {{ $subDate->format('H:i') }} WIB
                                            </p>
                                            <span class="text-[10px] text-slate-400">
                                                ({{ $subDate->diffForHumans() }})
                                            </span>
                                        </td>
                                        <td class="align-top">
                                            <div class="flex items-start gap-2 min-w-0">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border mt-0.5 shrink-0 {{ $pred->jenjang?->badgeClasses() ?? 'bg-slate-100 text-slate-700' }}">
                                                    {{ $pred->jenjang?->label() ?? 'Satuan' }}
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="font-bold text-slate-900 truncate">
                                                        {{ $pred->operator?->school_name ?? '-' }}
                                                    </p>
                                                    <p class="text-[11px] text-slate-500 truncate">
                                                        {{ $pred->operator?->name ?? '-' }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="align-top">
                                            <p class="font-semibold text-slate-900 leading-snug">
                                                {{ $pred->title }}
                                            </p>
                                            <p class="text-[11px] text-slate-400 truncate max-w-xs mt-0.5">
                                                {{ $pred->regulation_title_snapshot ?: ($pred->regulation?->title ?? 'Instrumen BAN-PDM') }}
                                            </p>

                                            <!-- Attached Documents Preview Pills (Also for Test Assertion Compliance) -->
                                            @if ($pred->documents->isNotEmpty())
                                                <div class="flex flex-wrap gap-1 mt-1.5">
                                                    @foreach ($pred->documents->take(3) as $attachedDoc)
                                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] bg-[#FAF8F5] border border-[#E8E4DC] text-slate-600 truncate max-w-[180px]"
                                                              title="{{ $attachedDoc->document_title }}">
                                                            {{ $attachedDoc->document_title }}
                                                        </span>
                                                    @endforeach
                                                    @if ($pred->documents->count() > 3)
                                                        <span class="text-[10px] text-slate-400 font-mono">
                                                            +{{ $pred->documents->count() - 3 }} berkas
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center align-top">
                                            <span class="font-bold text-xs font-mono text-[#0B2545] block">
                                                {{ $docCount }} Berkas
                                            </span>
                                            <div class="flex items-center justify-center gap-1.5 mt-1 text-[10px]">
                                                @if ($validCount > 0)
                                                    <span class="text-emerald-700 font-semibold">{{ $validCount }} ACC</span>
                                                @endif
                                                @if ($revisiCount > 0)
                                                    <span class="text-rose-700 font-semibold">{{ $revisiCount }} Revisi</span>
                                                @endif
                                                @if ($menungguCount > 0)
                                                    <span class="text-amber-700 font-semibold">{{ $menungguCount }} Menunggu</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center align-top">
                                            @if ($pred->final_score)
                                                <span class="font-bold text-xs font-mono text-[#0B2545] block">
                                                    {{ number_format((float) $pred->final_score, 1) }}%
                                                </span>
                                                <span class="px-1.5 py-0.2 rounded text-[10px] font-bold border inline-block mt-0.5 {{ $pred->gradeBadgeClasses() }}">
                                                    {{ $pred->predicted_grade ?? '-' }}
                                                </span>
                                            @else
                                                <span class="text-slate-400 text-xs">-</span>
                                            @endif
                                        </td>
                                        <td class="align-top">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $badge['classes'] }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $pred->admin_sync_status === 'all_valid' ? 'bg-emerald-500' : ($pred->admin_sync_status === 'has_revision' ? 'bg-rose-500' : 'bg-amber-500') }}"></span>
                                                {{ $badge['label'] }}
                                            </span>
                                        </td>
                                        <td class="text-right align-top">
                                            <a href="{{ route('admin.monitoring.prediction.show', $pred) }}"
                                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#0B2545] hover:bg-[#081D36] text-white text-xs font-semibold shadow-2xs transition group-hover:-translate-y-0.5">
                                                <span>Periksa Berkas</span>
                                                <span>&rarr;</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View for Sesi Pengiriman -->
                    <div class="lg:hidden divide-y divide-[#F1ECE5]">
                        @foreach ($predictions as $pred)
                            @php
                                $subDate = $pred->submitted_to_admin_at ?? $pred->created_at;
                                $badge = $pred->adminSyncBadge();
                            @endphp
                            <div class="p-4 space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $pred->jenjang?->badgeClasses() ?? 'bg-slate-100 text-slate-700' }}">
                                            {{ $pred->jenjang?->label() ?? 'Satuan' }}
                                        </span>
                                        <span class="text-xs font-bold text-slate-900">
                                            {{ $pred->operator?->school_name ?? '-' }}
                                        </span>
                                    </div>
                                    <span class="font-mono text-xs font-bold text-slate-400">#{{ $pred->id }}</span>
                                </div>

                                <div>
                                    <h3 class="text-xs font-bold text-slate-900">{{ $pred->title }}</h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        Tanggal Pengiriman: <strong class="text-slate-700">{{ $subDate->translatedFormat('d M Y, H:i') }} WIB</strong>
                                    </p>
                                </div>

                                <div class="flex items-center justify-between text-xs pt-2 border-t border-[#F1ECE5]">
                                    <span class="text-slate-500">{{ $pred->documents_count ?? $pred->documents->count() }} Berkas Terlampir</span>
                                    <a href="{{ route('admin.monitoring.prediction.show', $pred) }}" class="font-semibold text-[#00A2E9]">
                                        Periksa Berkas &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    @if ($predictions->hasPages())
                        <div class="p-4 border-t border-[#E8E4DC] bg-[#FAF8F5]">
                            {{ $predictions->links() }}
                        </div>
                    @endif
                @endif
            </div>

            <!-- TAB 2: Rincian Semua Berkas Fisik Terlampir (Flat View) -->
            <div x-show="viewTab === 'files'" style="display: none;">
                @if ($documents->isEmpty())
                    <x-admin.empty-state
                        title="Tidak ada dokumen fisik ditemukan"
                        description="Belum ada berkas dokumen yang cocok dengan filter yang dipilih.">
                        <x-slot:icon>
                            <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </x-slot:icon>
                    </x-admin.empty-state>
                @else
                    <!-- Desktop Table View -->
                    <div class="hidden lg:block overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Sekolah &amp; Operator</th>
                                    <th>Dokumen &amp; Indikator</th>
                                    <th>Komponen Standar</th>
                                    <th class="text-center">Skor Mandiri</th>
                                    <th>Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($documents as $doc)
                                    <tr>
                                        <td>
                                            <div class="flex items-start gap-2 min-w-0">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border mt-0.5 shrink-0 {{ $doc->jenjang->badgeClasses() }}">
                                                    {{ $doc->jenjang->label() }}
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-slate-900 truncate">{{ $doc->operator->school_name ?? '-' }}</p>
                                                    <p class="text-[11px] text-slate-500 truncate">{{ $doc->operator->name ?? '-' }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <p class="font-medium text-slate-900 leading-snug">{{ $doc->document_title }}</p>
                                            <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-[11px] text-slate-400">
                                                @if ($doc->indicator_code)
                                                    <span class="font-mono text-slate-700 bg-[#FAF8F5] border border-[#E8E4DC] px-1.5 py-0.2 rounded">{{ $doc->indicator_code }}</span>
                                                @endif
                                                <span>{{ strtoupper($doc->file_extension) }} &bull; {{ $doc->formatted_file_size }}</span>
                                                <span>&bull; {{ $doc->created_at->format('d M Y') }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <p class="font-medium text-slate-800">{{ $doc->standard_component }}</p>
                                            @if ($doc->regulation)
                                                <p class="text-[11px] text-slate-400 truncate max-w-[200px]" title="{{ $doc->regulation->title }}">
                                                    Acuan: {{ $doc->regulation->regulation_number ?? $doc->regulation->title }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if ($doc->self_score)
                                                <span class="font-bold text-[#0B2545]">
                                                    {{ number_format($doc->self_score, 1) }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border {{ $doc->status->badgeClasses() }}">
                                                {{ $doc->status->label() }}
                                            </span>
                                        </td>
                                        <td class="text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a href="{{ route('admin.monitoring.download', $doc) }}"
                                                   class="p-1.5 rounded-lg border border-[#E2DDD5] text-slate-600 hover:bg-[#FAF8F5] transition"
                                                   title="Unduh Dokumen">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                    </svg>
                                                </a>
                                                <a href="{{ $doc->prediction_id ? route('admin.monitoring.prediction.show', ['prediction' => $doc->prediction_id, 'highlight' => $doc->id]) : route('admin.monitoring.show', $doc) }}"
                                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#0B2545] hover:bg-[#081D36] text-white text-xs font-semibold shadow-2xs transition">
                                                    <span>Periksa &rarr;</span>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View for Flat Files -->
                    <div class="lg:hidden divide-y divide-[#F1ECE5]">
                        @foreach ($documents as $doc)
                            <div class="p-4 space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold border {{ $doc->jenjang->badgeClasses() }}">
                                            {{ $doc->jenjang->label() }}
                                        </span>
                                        <span class="text-xs font-bold text-slate-900">{{ $doc->operator->school_name ?? '-' }}</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $doc->status->badgeClasses() }}">
                                        {{ $doc->status->label() }}
                                    </span>
                                </div>

                                <div>
                                    <h3 class="text-xs font-bold text-slate-900">{{ $doc->document_title }}</h3>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $doc->standard_component }}
                                        @if ($doc->indicator_code)
                                            &bull; <span class="font-mono text-slate-600">{{ $doc->indicator_code }}</span>
                                        @endif
                                    </p>
                                </div>

                                <div class="flex items-center justify-between text-xs pt-2 border-t border-[#F1ECE5]">
                                    <span class="text-slate-400">{{ strtoupper($doc->file_extension) }} &bull; {{ $doc->formatted_file_size }}</span>
                                    <a href="{{ $doc->prediction_id ? route('admin.monitoring.prediction.show', ['prediction' => $doc->prediction_id, 'highlight' => $doc->id]) : route('admin.monitoring.show', $doc) }}" class="font-semibold text-[#00A2E9]">
                                        Periksa Berkas &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    @if ($documents->hasPages())
                        <div class="p-4 border-t border-[#E8E4DC] bg-[#FAF8F5]">
                            {{ $documents->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
