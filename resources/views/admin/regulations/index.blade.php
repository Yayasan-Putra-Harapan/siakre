@extends('layouts.admin')

@section('title', 'Peraturan Penilaian BAN-PDM')
@section('page_title', 'Peraturan Penilaian BAN-PDM')

@section('content')
    <div class="space-y-6" x-data>
        <!-- Editorial Hero Showcase: Regulasi & Dokumen Instrumen BAN-PDM (Direct Leopold's Inspired Dynamic Visual) -->
        <section class="editorial-hero grid grid-cols-1 lg:grid-cols-12 gap-0 border border-[#E8E4DC] overflow-hidden shadow-sm">
            <!-- Left Side: Editorial Typography & Actions -->
            <div class="lg:col-span-7 p-6 sm:p-8 lg:p-10 flex flex-col justify-between bg-white space-y-6 relative z-10">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                            <span class="w-2 h-2 rounded-full bg-[#00A2E9] animate-pulse"></span>
                            Pusat Dokumen &amp; Regulasi BAN-PDM
                        </span>
                        <span class="text-xs text-slate-400 font-mono">{{ $statusCounts['all'] }} Pedoman Terdaftar &bull; {{ $statusCounts['active'] }} Aktif</span>
                    </div>

                    <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-[#0B2545] leading-tight tracking-tight">
                        Pedoman &amp; Standar Instrumen Akreditasi
                    </h1>

                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-xl">
                        Dokumen acuan hukum resmi Badan Akreditasi Nasional Pendidikan Anak Usia Dini, Pendidikan Dasar, dan Pendidikan Menengah (BAN-PDM). Setiap jenjang (PAUD &amp; DASMEN) memiliki tepat 1 instrumen aktif yang mendasari bobot kriteria SAW 100%.
                    </p>
                </div>

                <div class="pt-2">
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('admin.regulations.create') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0B2545] hover:bg-[#081D36] text-white font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                            <svg class="w-3.5 h-3.5 text-[#00A2E9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            <span>Upload Aturan BAN-PDM</span>
                        </a>

                        <a href="#pedoman-aktif"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#E2DDD5] bg-[#FAF8F5] hover:bg-[#F3EFE9] text-[#0B2545] font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                            <svg class="w-3.5 h-3.5 text-[#00A2E9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Tinjau Pedoman Aktif</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Side: Dynamic Legal Document Folio & Wax Seal Showcase -->
            <div class="lg:col-span-5 bg-gradient-to-br from-[#FDFCFB] via-[#F7F4EF] to-[#EDE7DE] border-t lg:border-t-0 lg:border-l border-[#E8E4DC] p-6 sm:p-8 flex flex-col items-center justify-center relative overflow-hidden select-none">
                <!-- Subtle Radial Glow -->
                <div class="absolute inset-0 bg-radial from-amber-500/10 via-transparent to-transparent pointer-events-none animate-pulse-glow"></div>

                <div class="relative z-10 w-full max-w-sm space-y-4">
                    <!-- Academic Document Folio Card -->
                    <div class="bg-white/95 backdrop-blur-md rounded-2xl p-5 border border-[#E8E4DC] shadow-lg transition-all duration-300 hover:shadow-xl relative">
                        <!-- Golden Document Corner Ribbon -->
                        <div class="flex items-center justify-between pb-3 border-b border-[#F1ECE5]">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                                <span class="text-xs font-bold text-[#0B2545] tracking-wide uppercase">Naskah Regulasi Sah</span>
                            </div>
                            <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">
                                Terverifikasi BAN-PDM
                            </span>
                        </div>

                        <!-- Stacked Document Items with Wax Seal Accents -->
                        <div class="py-4 space-y-3">
                            <!-- Document 1: Instrumen PAUD -->
                            <div class="p-3 rounded-xl bg-[#FAF8F5] border border-[#E8E4DC] flex items-center justify-between gap-3 transition hover:bg-white hover:border-[#D8D2C7]">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-teal-50 border border-teal-200 text-teal-700 flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-[#0B2545]">Pedoman PAUD (TPA, PAUD, TK)</p>
                                        <p class="text-[10px] text-slate-500">Standar PAUD Holistik Integratif</p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200 shrink-0">
                                    Aktif
                                </span>
                            </div>

                            <!-- Document 2: Instrumen DASMEN -->
                            <div class="p-3 rounded-xl bg-[#FAF8F5] border border-[#E8E4DC] flex items-center justify-between gap-3 transition hover:bg-white hover:border-[#D8D2C7]">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-[#0B2545]">Pedoman DASMEN (SD, SMP, SMA)</p>
                                        <p class="text-[10px] text-slate-500">4 Komponen Inti Instrumen BAN-PDM</p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0">
                                    Aktif
                                </span>
                            </div>
                        </div>

                        <!-- Official Seal Bottom Ribbon -->
                        <div class="pt-2 border-t border-[#F1ECE5] flex items-center justify-between text-[11px] text-slate-500">
                            <span class="flex items-center gap-1.5 text-amber-700 font-semibold">
                                <svg class="w-3.5 h-3.5 text-amber-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                Validitas Dokumen Resmi
                            </span>
                            <span class="font-mono text-[#00A2E9]">SK BAN-PDM</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Active Guidelines Spotlight Cards (PAUD & DASMEN) -->
        <div id="pedoman-aktif" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Active PAUD -->
            <div class="modern-card p-5 border-l-4 border-l-[#00A2E9] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                            Pedoman Aktif: PAUD (TPA, PAUD, TK)
                        </span>
                        <span class="text-xs font-semibold text-emerald-700 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ $activePaud ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            {{ $activePaud ? '1 Aturan Aktif' : 'Belum Ada Aktif' }}
                        </span>
                    </div>
                    @if ($activePaud)
                        <h3 class="font-editorial text-lg font-bold text-[#0B2545] leading-snug">{{ $activePaud->title }}</h3>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ $activePaud->regulation_number ?: 'Tanpa Nomor SK' }} &bull; Tahun {{ $activePaud->year }} &bull; {{ $activePaud->components_count }} Komponen SAW
                        </p>
                    @else
                        <p class="text-xs text-slate-500 py-1">Belum ada peraturan BAN-PDM jenjang PAUD yang disahkan sebagai pedoman aktif.</p>
                    @endif
                </div>
                @if ($activePaud)
                    <div class="mt-4 pt-3 border-t border-[#F1ECE5] flex items-center justify-between text-xs">
                        <span class="text-slate-400">Disahkan: {{ $activePaud->approved_at?->translatedFormat('d M Y') ?? '-' }}</span>
                        <div class="flex items-center gap-2.5">
                            @if ($activePaud->file_path)
                                <button type="button"
                                        @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                            'url' => route('admin.regulations.preview', $activePaud),
                                            'downloadUrl' => route('admin.regulations.download', $activePaud),
                                            'name' => $activePaud->file_name,
                                            'extension' => strtolower($activePaud->file_extension ?? pathinfo($activePaud->file_name, PATHINFO_EXTENSION)),
                                            'size' => $activePaud->formatted_file_size,
                                        ]) }})"
                                        class="inline-flex items-center gap-1 font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Pratinjau Dokumen</span>
                                </button>
                                <span class="text-slate-300">&bull;</span>
                            @endif
                            <a href="{{ route('admin.regulations.review', $activePaud) }}" class="font-semibold text-[#00A2E9] hover:underline">
                                Review Struktur SAW &rarr;
                            </a>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Active DASMEN -->
            <div class="modern-card p-5 border-l-4 border-l-[#0B2545] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-[#FAF8F5] text-[#0B2545] border border-[#E8E4DC]">
                            Pedoman Aktif: DASMEN (SD, SMP, SMA)
                        </span>
                        <span class="text-xs font-semibold text-emerald-700 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ $activeDasmen ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            {{ $activeDasmen ? '1 Aturan Aktif' : 'Belum Ada Aktif' }}
                        </span>
                    </div>
                    @if ($activeDasmen)
                        <h3 class="font-editorial text-lg font-bold text-[#0B2545] leading-snug">{{ $activeDasmen->title }}</h3>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ $activeDasmen->regulation_number ?: 'Tanpa Nomor SK' }} &bull; Tahun {{ $activeDasmen->year }} &bull; {{ $activeDasmen->components_count }} Komponen SAW
                        </p>
                    @else
                        <p class="text-xs text-slate-500 py-1">Belum ada peraturan BAN-PDM jenjang DASMEN yang disahkan sebagai pedoman aktif.</p>
                    @endif
                </div>
                @if ($activeDasmen)
                    <div class="mt-4 pt-3 border-t border-[#F1ECE5] flex items-center justify-between text-xs">
                        <span class="text-slate-400">Disahkan: {{ $activeDasmen->approved_at?->translatedFormat('d M Y') ?? '-' }}</span>
                        <div class="flex items-center gap-2.5">
                            @if ($activeDasmen->file_path)
                                <button type="button"
                                        @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                            'url' => route('admin.regulations.preview', $activeDasmen),
                                            'downloadUrl' => route('admin.regulations.download', $activeDasmen),
                                            'name' => $activeDasmen->file_name,
                                            'extension' => strtolower($activeDasmen->file_extension ?? pathinfo($activeDasmen->file_name, PATHINFO_EXTENSION)),
                                            'size' => $activeDasmen->formatted_file_size,
                                        ]) }})"
                                        class="inline-flex items-center gap-1 font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Pratinjau Dokumen</span>
                                </button>
                                <span class="text-slate-300">&bull;</span>
                            @endif
                            <a href="{{ route('admin.regulations.review', $activeDasmen) }}" class="font-semibold text-[#00A2E9] hover:underline">
                                Review Struktur SAW &rarr;
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Status Navigation Tabs (Semua, Aktif, Tidak Aktif) -->
        <div class="bg-white border border-[#E8E4DC] rounded-xl p-2.5 flex items-center gap-1 overflow-x-auto no-scrollbar">
            <span class="text-xs font-bold text-[#0B2545] px-2 shrink-0 uppercase tracking-wider">Status:</span>
            <div class="segmented-track overflow-x-auto no-scrollbar flex-1">
                <a href="{{ route('admin.regulations.index', array_merge(request()->except('status', 'page'), ['status' => 'semua'])) }}"
                   class="segmented-item {{ !request('status') || request('status') === 'semua' ? 'active' : '' }}">
                    Semua ({{ $statusCounts['all'] }})
                </a>
                <a href="{{ route('admin.regulations.index', array_merge(request()->except('status', 'page'), ['status' => 'aktif'])) }}"
                   class="segmented-item {{ in_array(request('status'), ['aktif', 'active'], true) ? 'active' : '' }}">
                    Aktif ({{ $statusCounts['active'] }})
                </a>
                <a href="{{ route('admin.regulations.index', array_merge(request()->except('status', 'page'), ['status' => 'tidak_aktif'])) }}"
                   class="segmented-item {{ in_array(request('status'), ['tidak_aktif', 'inactive'], true) ? 'active' : '' }}">
                    Tidak Aktif ({{ $statusCounts['inactive'] }})
                </a>
            </div>
        </div>

        <!-- Search & Scope Filter Bar -->
        <div class="modern-card p-4">
            <form method="GET" action="{{ route('admin.regulations.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                <div class="lg:col-span-5">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Judul / Nomor BAN-PDM</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Contoh: Kepmendikbud, Instrumen PAUD, BAN-PDM..."
                               class="w-full pl-9 pr-3.5 py-2 rounded-lg border border-[#E2DDD5] bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10 transition">
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori Jenjang BAN-PDM</label>
                    <select name="jenjang"
                            class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] bg-white text-xs text-slate-900 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10 transition">
                        <option value="semua">Semua Kategori (PAUD &amp; DASMEN)</option>
                        @foreach ($scopeOptions as $scope)
                            <option value="{{ $scope->value }}" @selected(request('jenjang') === $scope->value)>
                                {{ $scope->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Status Regulasi</label>
                    <select name="status"
                            class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] bg-white text-xs text-slate-900 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10 transition">
                        <option value="semua" @selected(!request('status') || request('status') === 'semua')>Semua ({{ $statusCounts['all'] }})</option>
                        <option value="aktif" @selected(in_array(request('status'), ['aktif', 'active'], true))>Aktif ({{ $statusCounts['active'] }})</option>
                        <option value="tidak_aktif" @selected(in_array(request('status'), ['tidak_aktif', 'inactive'], true))>Tidak Aktif ({{ $statusCounts['inactive'] }})</option>
                    </select>
                </div>

                <div class="lg:col-span-2 flex items-end gap-2">
                    <button type="submit"
                            class="flex-1 py-2 px-3.5 rounded-lg bg-[#0B2545] hover:bg-[#081D36] text-white font-semibold text-xs shadow-2xs transition cursor-pointer">
                        Filter
                    </button>
                    @if (request()->hasAny(['search', 'jenjang', 'status']))
                        <a href="{{ route('admin.regulations.index') }}"
                           class="py-2 px-3 rounded-lg border border-[#E2DDD5] bg-white hover:bg-[#FAF8F5] text-slate-600 text-xs font-semibold transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Regulations List -->
        <div class="modern-card overflow-hidden">
            @if ($regulations->isEmpty())
                <x-admin.empty-state
                    title="Belum ada peraturan penilaian ditemukan"
                    description="Mulai buat aturan BAN-PDM untuk jenjang PAUD atau DASMEN melalui unggah dokumen otomatis atau input kriteria manual."
                    :actionUrl="route('admin.regulations.create')"
                    actionLabel="+ Upload Aturan BAN-PDM">
                    <x-slot:icon>
                        <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </x-slot:icon>
                </x-admin.empty-state>
            @else
                <div class="divide-y divide-[#F1ECE5]">
                    @foreach ($regulations as $reg)
                        @php
                            $rules = $reg->scoring_rules ?? [];
                            $isActiveReg = $reg->status === \App\Enums\RegulationStatus::Active;
                            $isArchivedReg = $reg->status === \App\Enums\RegulationStatus::Archived;
                        @endphp
                        <div class="p-5 sm:p-6 transition flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 {{ $isActiveReg ? 'bg-white' : 'bg-[#FAF8F5]/40' }} hover:bg-[#FAF8F5]/60">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $reg->jenjang_badge }}">
                                        {{ $reg->scope_label }}
                                    </span>
                                    @if ($isActiveReg)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#FAF8F5] text-slate-500 border border-[#E8E4DC]">
                                            Tidak Aktif
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-[#F1ECE5] text-slate-700">
                                        {{ $reg->input_mode === 'upload' ? 'Otomatis Dokumen' : 'Input Manual' }}
                                    </span>
                                    <span class="text-xs text-slate-500 font-medium">Tahun {{ $reg->year }}</span>
                                    @if ($isActiveReg && $reg->approved_at)
                                        <span class="text-[11px] font-medium text-slate-500">
                                            &bull; Disahkan {{ $reg->approved_at->translatedFormat('d M Y') }}
                                        </span>
                                    @endif
                                </div>

                                <div>
                                    <h3 class="font-editorial text-lg sm:text-xl font-bold text-[#0B2545] leading-snug">{{ $reg->title }}</h3>
                                    @if ($reg->regulation_number)
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $reg->regulation_number }}</p>
                                    @endif
                                </div>

                                <!-- Dotted Leader Scoring Rules (From Video 00:17) -->
                                <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px]">
                                    <span class="font-semibold text-slate-700 bg-[#F7F4EF] px-2.5 py-0.5 rounded-md border border-[#E8E4DC]">
                                        {{ $reg->components_count }} Komponen SAW
                                    </span>
                                    <span class="font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                                        A &ge; {{ $rules['grade_a_min'] ?? 91 }}
                                    </span>
                                    <span class="font-semibold text-[#00A2E9] bg-[#EBF8FD] border border-[#B9E3F8] px-2 py-0.5 rounded">
                                        B &ge; {{ $rules['grade_b_min'] ?? 81 }}
                                    </span>
                                    <span class="font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded">
                                        C &ge; {{ $rules['grade_c_min'] ?? 71 }}
                                    </span>
                                    <span class="font-semibold text-rose-800 bg-rose-50 border border-rose-200 px-2 py-0.5 rounded">
                                        TT &lt; {{ $rules['grade_c_min'] ?? 71 }}
                                    </span>
                                    @if ($reg->input_mode === 'upload' && $reg->file_path)
                                        <span class="text-slate-400">
                                            &bull; Berkas: {{ strtoupper($reg->file_extension) }} ({{ $reg->formatted_file_size }})
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('admin.regulations.review', $reg) }}"
                                   class="h-9 inline-flex items-center gap-1.5 px-3.5 rounded-xl border border-[#E2DDD5] bg-white hover:bg-[#FAF8F5] text-slate-700 text-xs font-semibold shadow-2xs transition">
                                    <svg class="w-3.5 h-3.5 text-[#00A2E9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    <span>Review &amp; Edit Struktur</span>
                                </a>

                                @if (! $isActiveReg)
                                    <form method="POST"
                                          action="{{ route('admin.regulations.activate', $reg) }}"
                                          data-confirm="Aktifkan aturan ini untuk {{ $reg->scope_label }}? Aturan aktif sebelumnya pada jenjang ini akan menjadi tidak aktif."
                                          data-confirm-title="Aktifkan Pedoman BAN-PDM"
                                          data-confirm-button="Ya, Aktifkan"
                                          data-confirm-variant="primary"
                                          class="inline-flex">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="h-9 inline-flex items-center gap-1.5 px-3.5 rounded-xl border border-[#E2DDD5] bg-white hover:bg-[#FAF8F5] text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span>Jadikan Aktif</span>
                                        </button>
                                    </form>
                                @endif

                                @if ($reg->file_path)
                                    <button type="button"
                                            @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                                'url' => route('admin.regulations.preview', $reg),
                                                'downloadUrl' => route('admin.regulations.download', $reg),
                                                'name' => $reg->file_name,
                                                'extension' => strtolower($reg->file_extension ?? pathinfo($reg->file_name, PATHINFO_EXTENSION)),
                                                'size' => $reg->formatted_file_size,
                                            ]) }})"
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-xl border border-[#E2DDD5] text-slate-600 hover:bg-[#FAF8F5] transition cursor-pointer"
                                            title="Pratinjau File Resmi BAN-PDM">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                    <a href="{{ route('admin.regulations.download', $reg) }}"
                                       class="h-9 w-9 inline-flex items-center justify-center rounded-xl border border-[#E2DDD5] text-slate-600 hover:bg-[#FAF8F5] transition"
                                       title="Download File Asli">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                    </a>
                                @endif

                                @if (! $isActiveReg)
                                    <form method="POST"
                                          action="{{ route('admin.regulations.destroy', $reg) }}"
                                          data-confirm="Hapus peraturan ini beserta seluruh komponen dan pertanyaannya?"
                                          data-confirm-title="Hapus Peraturan"
                                          data-confirm-button="Ya, Hapus"
                                          data-confirm-variant="danger"
                                          class="inline-flex">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="h-9 w-9 inline-flex items-center justify-center rounded-xl text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus Peraturan">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($regulations->hasPages())
                    <div class="p-4 border-t border-[#E8E4DC] bg-[#FAF8F5]">
                        {{ $regulations->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
