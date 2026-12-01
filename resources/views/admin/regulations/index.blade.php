@extends('layouts.admin')

@section('title', 'Peraturan Penilaian BAN-PDM')
@section('page_title', 'Peraturan Penilaian BAN-PDM')

@section('content')
    <div class="space-y-6" x-data>
        <!-- Clean Full-Width Header Card -->
        <section class="modern-card p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                        <span class="w-2 h-2 rounded-full bg-[#2563EB] animate-pulse"></span>
                        Pusat Dokumen &amp; Regulasi BAN-PDM
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ $statusCounts['all'] }} Pedoman Terdaftar &bull; {{ $statusCounts['active'] }} Aktif</span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#051847] leading-tight tracking-tight">
                    Pedoman &amp; <span class="adm-text-gradient">Standar Instrumen</span>
                </h1>

                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-2xl">
                    Dokumen acuan resmi BAN-PDM untuk jenjang PAUD &amp; DASMEN. Setiap kategori memiliki tepat 1 pedoman aktif sebagai dasar komponen dan bobot SAW.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('admin.regulations.create') }}"
                   class="btn-sheen inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs shadow-md shadow-[#2563EB]/25 transition hover:-translate-y-0.5 duration-200">
                    <svg class="w-4 h-4 text-[#C9DCFE]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    <span>Upload Aturan BAN-PDM</span>
                </a>

                <a href="#pedoman-aktif"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#C9DCFE] bg-[#EEF4FF]/70 hover:bg-[#C9DCFE]/45 text-[#051847] font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                    <span>Tinjau Pedoman Aktif</span>
                </a>
            </div>
        </section>

        <!-- Active Guidelines Spotlight Cards (PAUD & DASMEN) -->
        <div id="pedoman-aktif" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Active PAUD -->
            <div class="modern-card p-5 border-l-4 border-l-[#2563EB] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-[#EEF4FF] text-[#2563EB] border border-[#B2CCFD]">
                            Pedoman Aktif: PAUD (TPA, PAUD, TK)
                        </span>
                        <span class="text-xs font-semibold text-emerald-700 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ $activePaud ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            {{ $activePaud ? '1 Aturan Aktif' : 'Belum Ada Aktif' }}
                        </span>
                    </div>
                    @if ($activePaud)
                        <h3 class="font-extrabold tracking-tight text-lg font-bold text-[#051847] leading-snug">{{ $activePaud->title }}</h3>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ $activePaud->regulation_number ?: 'Tanpa Nomor SK' }} &bull; Tahun {{ $activePaud->year }} &bull; {{ $activePaud->components_count }} Komponen SAW
                        </p>
                    @else
                        <p class="text-xs text-slate-500 py-1">Belum ada peraturan BAN-PDM jenjang PAUD yang disahkan sebagai pedoman aktif.</p>
                    @endif
                </div>
                @if ($activePaud)
                    <div class="mt-4 pt-3 border-t border-[#EDF2FC] flex items-center justify-between text-xs">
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
                            <a href="{{ route('admin.regulations.review', $activePaud) }}" class="font-semibold text-[#2563EB] hover:underline">
                                Review Struktur SAW &rarr;
                            </a>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Active DASMEN -->
            <div class="modern-card p-5 border-l-4 border-l-[#051847] flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-[#F5F8FE] text-[#051847] border border-[#DCE5F6]">
                            Pedoman Aktif: DASMEN (SD, SMP, SMA)
                        </span>
                        <span class="text-xs font-semibold text-emerald-700 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ $activeDasmen ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            {{ $activeDasmen ? '1 Aturan Aktif' : 'Belum Ada Aktif' }}
                        </span>
                    </div>
                    @if ($activeDasmen)
                        <h3 class="font-extrabold tracking-tight text-lg font-bold text-[#051847] leading-snug">{{ $activeDasmen->title }}</h3>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ $activeDasmen->regulation_number ?: 'Tanpa Nomor SK' }} &bull; Tahun {{ $activeDasmen->year }} &bull; {{ $activeDasmen->components_count }} Komponen SAW
                        </p>
                    @else
                        <p class="text-xs text-slate-500 py-1">Belum ada peraturan BAN-PDM jenjang DASMEN yang disahkan sebagai pedoman aktif.</p>
                    @endif
                </div>
                @if ($activeDasmen)
                    <div class="mt-4 pt-3 border-t border-[#EDF2FC] flex items-center justify-between text-xs">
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
                            <a href="{{ route('admin.regulations.review', $activeDasmen) }}" class="font-semibold text-[#2563EB] hover:underline">
                                Review Struktur SAW &rarr;
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Status Navigation Tabs (Semua, Aktif, Tidak Aktif) -->
        <div class="bg-white border border-[#DCE5F6] rounded-xl p-2.5 flex items-center gap-1 overflow-x-auto no-scrollbar">
            <span class="text-xs font-bold text-[#051847] px-2 shrink-0 uppercase tracking-wider">Status:</span>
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
                               class="w-full pl-9 pr-3.5 py-2 rounded-lg border border-[#C9DCFE] bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10 transition">
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori Jenjang BAN-PDM</label>
                    <select name="jenjang"
                            class="w-full px-3 py-2 rounded-lg border border-[#C9DCFE] bg-white text-xs text-slate-900 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10 transition">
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
                            class="w-full px-3 py-2 rounded-lg border border-[#C9DCFE] bg-white text-xs text-slate-900 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10 transition">
                        <option value="semua" @selected(!request('status') || request('status') === 'semua')>Semua ({{ $statusCounts['all'] }})</option>
                        <option value="aktif" @selected(in_array(request('status'), ['aktif', 'active'], true))>Aktif ({{ $statusCounts['active'] }})</option>
                        <option value="tidak_aktif" @selected(in_array(request('status'), ['tidak_aktif', 'inactive'], true))>Tidak Aktif ({{ $statusCounts['inactive'] }})</option>
                    </select>
                </div>

                <div class="lg:col-span-2 flex items-end gap-2">
                    <button type="submit"
                            class="flex-1 py-2 px-3.5 rounded-lg bg-[#051847] hover:bg-[#1B4CB8] text-white font-semibold text-xs shadow-2xs transition cursor-pointer">
                        Filter
                    </button>
                    @if (request()->hasAny(['search', 'jenjang', 'status']))
                        <a href="{{ route('admin.regulations.index') }}"
                           class="py-2 px-3 rounded-lg border border-[#C9DCFE] bg-white hover:bg-[#F5F8FE] text-slate-600 text-xs font-semibold transition">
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
                <div class="divide-y divide-[#EDF2FC]">
                    @foreach ($regulations as $reg)
                        @php
                            $rules = $reg->scoring_rules ?? [];
                            $isActiveReg = $reg->status === \App\Enums\RegulationStatus::Active;
                            $isArchivedReg = $reg->status === \App\Enums\RegulationStatus::Archived;
                        @endphp
                        <div class="p-5 sm:p-6 transition flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 {{ $isActiveReg ? 'bg-white' : 'bg-[#F5F8FE]/40' }} hover:bg-[#F5F8FE]/60">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $reg->jenjang_badge }}">
                                        {{ $reg->scope_label }}
                                    </span>
                                    @if ($isActiveReg)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#EEF4FF] text-[#2563EB] border border-[#B2CCFD]">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-[#F5F8FE] text-slate-500 border border-[#DCE5F6]">
                                            Tidak Aktif
                                        </span>
                                    @endif
                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium bg-[#EDF2FC] text-slate-700">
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
                                    <h3 class="font-extrabold tracking-tight text-lg sm:text-xl font-bold text-[#051847] leading-snug">{{ $reg->title }}</h3>
                                    @if ($reg->regulation_number)
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $reg->regulation_number }}</p>
                                    @endif
                                </div>

                                <!-- Dotted Leader Scoring Rules (From Video 00:17) -->
                                <div class="flex flex-wrap items-center gap-2 pt-1 text-[11px]">
                                    <span class="font-semibold text-slate-700 bg-[#EEF4FF] px-2.5 py-0.5 rounded-md border border-[#DCE5F6]">
                                        {{ $reg->components_count }} Komponen SAW
                                    </span>
                                    <span class="font-semibold text-emerald-800 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                                        A &ge; {{ $rules['grade_a_min'] ?? 91 }}
                                    </span>
                                    <span class="font-semibold text-[#2563EB] bg-[#EEF4FF] border border-[#B2CCFD] px-2 py-0.5 rounded">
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
                                   class="h-9 inline-flex items-center gap-1.5 px-3.5 rounded-xl border border-[#C9DCFE] bg-white hover:bg-[#F5F8FE] text-slate-700 text-xs font-semibold shadow-2xs transition">
                                    <svg class="w-3.5 h-3.5 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                                                class="h-9 inline-flex items-center gap-1.5 px-3.5 rounded-xl border border-[#C9DCFE] bg-white hover:bg-[#F5F8FE] text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer">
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
                                            class="h-9 w-9 inline-flex items-center justify-center rounded-xl border border-[#C9DCFE] text-slate-600 hover:bg-[#F5F8FE] transition cursor-pointer"
                                            title="Pratinjau File Resmi BAN-PDM">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                    <a href="{{ route('admin.regulations.download', $reg) }}"
                                       class="h-9 w-9 inline-flex items-center justify-center rounded-xl border border-[#C9DCFE] text-slate-600 hover:bg-[#F5F8FE] transition"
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
                    <div class="p-4 border-t border-[#DCE5F6] bg-[#F5F8FE]">
                        {{ $regulations->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
