@extends('layouts.admin')

@section('title', 'Drive Sekolah - ' . $selectedUnit->displayName())
@section('page_title', 'Drive Sekolah')

@section('content')
@php
    $unitTheme = $selectedUnit->jenjang->themeColors();
    $selectedOperators = $selectedUnit->activeAssignments
        ->pluck('user')
        ->filter()
        ->unique('id')
        ->values();
@endphp

<div class="space-y-6">
    <!-- Read-Only Governance Header -->
    <section class="modern-card p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div class="space-y-2.5 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                    <svg class="w-3.5 h-3.5 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>Mode Pantau (Read-Only)</span>
                </span>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                    Drive Terpisah Per Lembaga Sekolah
                </span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#051847] tracking-tight leading-tight">
                Drive Arsip <span class="adm-text-gradient">Lembaga Sekolah</span>
            </h1>

            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                Pantau dokumen dan folder yang diunggah oleh operator tiap satuan pendidikan (TPA sampai SMA). Hak akses Administrator bersifat <strong>hanya melihat &amp; mengunduh</strong> tanpa wewenang menambah, mengubah, maupun menghapus isi drive lembaga.
            </p>
        </div>

        <div class="p-4 rounded-2xl bg-[#F5F8FE] border border-[#DCE5F6] min-w-[240px] space-y-1.5 text-xs shrink-0">
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-500 font-medium">Lembaga Dipilih</span>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $selectedUnit->jenjang->badgeClasses() }}">
                    {{ $selectedUnit->displayCode() }}
                </span>
            </div>
            <p class="font-extrabold text-sm text-[#051847] truncate">{{ $selectedUnit->displayName() }}</p>
            <p class="text-[11px] text-slate-500 font-mono">
                {{ $selectedSummary['folders_count'] }} Folder &bull; {{ $selectedSummary['files_count'] }} Berkas &bull; {{ number_format($selectedSummary['total_bytes'] / 1048576, 2) }} MB
            </p>
        </div>
    </section>

    <!-- Per-Unit Drive Selector Cards (Strictly Isolated TPA -> SMA) -->
    <section class="space-y-3">
        <div class="flex items-center justify-between gap-2 px-1">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#051847]">
                Pilih Lembaga Sekolah (Urutan Jenjang TPA &rarr; SMA)
            </h2>
            <span class="text-[11px] text-slate-500">Setiap unit memiliki ruang penyimpanan terpisah</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach ($schoolUnits as $unit)
                @php
                    $isSelected = $unit->id === $selectedUnit->id;
                    $stats = $unitSummaries[$unit->id] ?? ['folders_count' => 0, 'files_count' => 0, 'total_bytes' => 0];
                    $cardTheme = $unit->jenjang->themeColors();
                    $unitImg = asset('images/units/' . strtolower($unit->jenjang->value) . '.jpg');
                @endphp
                <a href="{{ route('admin.drives.index', ['unit' => $unit->id]) }}"
                   class="modern-card p-3.5 flex flex-col justify-between gap-2.5 transition-all duration-200 {{ $isSelected ? 'ring-2 ring-[#2563EB] border-[#2563EB] bg-white shadow-md' : 'hover:border-[#6091F4] hover:bg-[#F5F8FE]/60' }}"
                   style="border-top: 3.5px solid {{ $cardTheme['primary'] }};">
                    <div class="flex items-center justify-between gap-1.5">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $unit->jenjang->badgeClasses() }}">
                            {{ $unit->displayCode() }}
                        </span>
                        @if ($isSelected)
                            <span class="px-1.5 py-0.2 rounded-full text-[9px] font-bold bg-[#2563EB] text-white">
                                Aktif
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-[#F5F8FE] border border-[#DCE5F6] p-1 shrink-0 flex items-center justify-center overflow-hidden">
                            <img src="{{ $unitImg }}" alt="{{ $unit->displayName() }}" class="w-full h-full object-contain">
                        </div>
                        <p class="text-xs font-bold text-[#051847] leading-snug line-clamp-2">
                            {{ $unit->displayName() }}
                        </p>
                    </div>

                    <div class="pt-2 border-t border-[#EDF2FC] text-[10px] text-slate-500 font-medium flex items-center justify-between gap-1">
                        <span>{{ $stats['folders_count'] }} Folder</span>
                        <span class="font-bold text-[#051847]">{{ $stats['files_count'] }} File</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <!-- Selected School Unit Drive Workspace (Strictly Scoped & Read-Only) -->
    <div class="modern-card overflow-hidden">
        <!-- Unit Banner + Operator Info -->
        <div class="px-5 py-4 bg-[#F5F8FE] border-b border-[#DCE5F6] flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white border border-[#DCE5F6] p-1.5 shrink-0 flex items-center justify-center shadow-2xs">
                    <img src="{{ asset('images/units/' . strtolower($selectedUnit->jenjang->value) . '.jpg') }}"
                         alt="{{ $selectedUnit->displayName() }}"
                         class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base sm:text-lg font-extrabold text-[#051847] truncate">
                            Drive {{ $selectedUnit->displayName() }}
                        </h2>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border bg-white text-[#1B4CB8] border-[#C9DCFE]">
                            Hanya Lihat &amp; Unduh
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 truncate">
                        NPSN: {{ $selectedUnit->npsn ?: '-' }}
                        @if ($selectedOperators->isNotEmpty())
                            &bull; Operator Pengelola: <strong>{{ $selectedOperators->pluck('name')->implode(', ') }}</strong>
                        @else
                            &bull; Belum ada operator aktif ditugaskan
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 text-xs text-slate-600 shrink-0 font-mono">
                <span>{{ $selectedSummary['folders_count'] }} Folder</span>
                <span>&bull;</span>
                <span>{{ $selectedSummary['files_count'] }} File</span>
                <span>&bull;</span>
                <span class="font-bold text-[#1B4CB8]">{{ number_format($selectedSummary['total_bytes'] / 1048576, 2) }} MB</span>
            </div>
        </div>

        <!-- Breadcrumb & Scoped Search Toolbar -->
        <div class="px-5 py-3.5 bg-white border-b border-[#DCE5F6] flex flex-col md:flex-row md:items-center justify-between gap-3">
            <nav class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                <a href="{{ route('admin.drives.index', ['unit' => $selectedUnit->id]) }}"
                   class="px-2.5 py-1 rounded-lg transition {{ !$currentFolder ? 'bg-[#EEF4FF] text-[#1B4CB8] font-bold border border-[#C9DCFE]' : 'text-slate-600 hover:bg-[#F5F8FE]' }}">
                    Root Drive {{ $selectedUnit->displayCode() }}
                </a>
                @foreach ($breadcrumbs as $crumb)
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('admin.drives.index', ['unit' => $selectedUnit->id, 'folder' => $crumb->id]) }}"
                       class="px-2.5 py-1 rounded-lg transition {{ $currentFolder && $currentFolder->id === $crumb->id ? 'bg-[#EEF4FF] text-[#1B4CB8] font-bold border border-[#C9DCFE]' : 'text-slate-600 hover:bg-[#F5F8FE]' }}">
                        {{ $crumb->name }}
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('admin.drives.index') }}" class="flex items-center gap-2 w-full md:w-80">
                <input type="hidden" name="unit" value="{{ $selectedUnit->id }}">
                @if ($currentFolder)
                    <input type="hidden" name="folder" value="{{ $currentFolder->id }}">
                @endif
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari di drive {{ $selectedUnit->displayCode() }}..."
                       class="flex-1 px-3.5 py-2 rounded-xl border border-[#C9DCFE] bg-[#F5F8FE]/70 focus:bg-white text-xs text-[#051847] focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#C9DCFE]">
                <button type="submit"
                        class="px-3.5 py-2 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white text-xs font-bold transition cursor-pointer">
                    Cari
                </button>
                @if ($search !== '')
                    <a href="{{ route('admin.drives.index', array_filter(['unit' => $selectedUnit->id, 'folder' => $currentFolder?->id])) }}"
                       class="px-3 py-2 rounded-xl border border-[#DCE5F6] text-xs text-slate-600 font-semibold hover:bg-[#F5F8FE]">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="p-5 sm:p-6 space-y-6">
            <!-- Folders Section (Read-Only Browse) -->
            @if ($folders->isNotEmpty())
                <section class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                        Folder Arsip ({{ $folders->count() }})
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                        @foreach ($folders as $folder)
                            <a href="{{ route('admin.drives.index', ['unit' => $selectedUnit->id, 'folder' => $folder->id]) }}"
                               class="p-4 rounded-xl border border-[#DCE5F6] bg-white hover:border-[#6091F4] hover:bg-[#F5F8FE]/50 transition group flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border"
                                     style="background-color: {{ $unitTheme['light'] }}; color: {{ $unitTheme['primary'] }}; border-color: {{ $unitTheme['soft_border'] }};">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z" />
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs sm:text-sm font-bold text-[#051847] truncate group-hover:text-[#2563EB] transition">
                                        {{ $folder->name }}
                                    </p>
                                    @if ($folder->description)
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $folder->description }}</p>
                                    @endif
                                    <p class="text-[11px] text-slate-400 mt-1">
                                        {{ $folder->files_count }} file &bull; {{ $folder->children_count }} subfolder
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- Files Section (Read-Only Preview & Download Only) -->
            <section class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                        Daftar Berkas ({{ $files->count() }})
                    </h3>
                    <span class="text-[11px] text-slate-400">
                        Hanya tampil berkas milik {{ $selectedUnit->displayName() }}
                    </span>
                </div>

                @if ($files->isEmpty())
                    <div class="p-10 rounded-2xl border border-dashed border-[#C9DCFE] bg-[#F5F8FE]/50 text-center space-y-1.5">
                        <p class="font-bold text-[#051847] text-sm">
                            @if ($search !== '')
                                Tidak ada berkas atau folder yang cocok dengan pencarian "{{ $search }}".
                            @elseif ($currentFolder)
                                Belum ada berkas di dalam folder "{{ $currentFolder->name }}".
                            @else
                                Belum ada berkas di Drive {{ $selectedUnit->displayName() }}.
                            @endif
                        </p>
                        <p class="text-xs text-slate-500">
                            Berkas akan tampil otomatis di sini saat Operator unit {{ $selectedUnit->displayName() }} mengunggah ke Drive sekolahnya.
                        </p>
                    </div>
                @else
                    <div class="rounded-xl border border-[#DCE5F6] divide-y divide-[#EDF2FC] overflow-hidden bg-white">
                        @foreach ($files as $file)
                            <div class="p-4 hover:bg-[#F5F8FE]/60 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold uppercase border shrink-0 bg-[#EEF4FF] text-[#1B4CB8] border-[#C9DCFE]">
                                            {{ strtoupper($file->file_extension ?: 'FILE') }}
                                        </span>
                                        <h4 class="text-xs sm:text-sm font-bold text-[#051847] truncate">
                                            {{ $file->title ?: $file->file_name }}
                                        </h4>
                                    </div>
                                    <p class="text-[11px] text-slate-500 truncate">
                                        {{ $file->file_name }}
                                        &bull; {{ $file->formatted_file_size }}
                                        &bull; {{ $file->created_at->translatedFormat('d M Y, H:i') }}
                                        @if ($file->owner)
                                            &bull; Pengunggah: <strong>{{ $file->owner->name }}</strong>
                                        @endif
                                        @if ($search !== '' && $file->folder)
                                            &bull; Folder: <strong>{{ $file->folder->name }}</strong>
                                        @endif
                                    </p>
                                    @if ($file->description)
                                        <p class="text-[11px] text-slate-400 truncate">{{ $file->description }}</p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <button type="button"
                                            @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                                'url' => route('admin.drives.files.preview', [$selectedUnit, $file]),
                                                'downloadUrl' => route('admin.drives.files.download', [$selectedUnit, $file]),
                                                'name' => $file->title ? $file->title . ' (' . $file->file_name . ')' : $file->file_name,
                                                'extension' => strtolower($file->file_extension ?? pathinfo($file->file_name, PATHINFO_EXTENSION)),
                                            ]) }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-[#C9DCFE] hover:bg-[#EEF4FF] text-[#1B4CB8] text-xs font-semibold transition cursor-pointer">
                                        <span>Pratinjau</span>
                                    </button>

                                    <a href="{{ route('admin.drives.files.download', [$selectedUnit, $file]) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white text-xs font-bold transition">
                                        <span>Unduh</span>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
