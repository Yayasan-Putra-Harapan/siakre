@extends('layouts.operator')

@section('title', 'Drive Sekolah ' . ($operator->jenjang?->label() ?? ''))
@section('page_title', 'Drive Sekolah')

@php
    $opUnit = $operator->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opTheme = $opJenjang->themeColors();
    $opSchoolName = $operator->effectiveSchoolName();
@endphp

@section('content')
<div class="space-y-6"
     x-data="{
        showFolderModal: false,
        showUploadModal: false,
        renameFolderId: null,
        renameFolderAction: '',
        renameFolderName: '',
        renameFolderDesc: ''
     }">

    <!-- Clean Thunderbird Top Header -->
    <section class="thunderbird-card p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div class="space-y-2 max-w-2xl">
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Drive Arsip Sekolah
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                Tempat menyimpan dokumen pribadi {{ $opSchoolName }}.
            </p>
            <div class="flex flex-wrap items-center gap-4 pt-1 text-xs font-semibold text-slate-600">
                <span><strong class="text-slate-900">{{ $totalFolders }}</strong> Folder</span>
                <span>&bull;</span>
                <span><strong class="text-slate-900">{{ $totalFiles }}</strong> File</span>
                <span>&bull;</span>
                <span><strong style="color: {{ $opTheme['dark'] }};">{{ number_format($totalBytes / 1048576, 1) }} MB</strong> Terpakai</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <button type="button"
                    @click="showUploadModal = !showUploadModal; showFolderModal = false"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-white font-bold text-xs sm:text-sm shadow-sm transition cursor-pointer hover:opacity-95"
                    style="background-color: {{ $opTheme['primary'] }};">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                <span>Upload File</span>
            </button>

            <button type="button"
                    @click="showFolderModal = !showFolderModal; showUploadModal = false"
                    class="op-hover-tile inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border bg-white font-semibold text-xs sm:text-sm transition cursor-pointer"
                    style="border-color: {{ $opTheme['soft_border'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
                </svg>
                <span>Buat Folder</span>
            </button>
        </div>
    </section>

    <!-- Collapsible Create Folder Form -->
    <div x-show="showFolderModal" x-transition class="thunderbird-card p-5 sm:p-6 space-y-4" style="display: none;">
        <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <h3 class="text-sm sm:text-base font-bold text-slate-900">
                Buat Folder {{ $currentFolder ? 'di "'.$currentFolder->name.'"' : 'Baru' }}
            </h3>
            <button type="button" @click="showFolderModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <form method="POST" action="{{ route('operator.drive.folders.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $currentFolder?->id }}">
            <div class="sm:col-span-5">
                <input type="text" name="name" required placeholder="Nama Folder (contoh: Bukti Mengajar)"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50 focus:bg-white focus:outline-none transition">
            </div>
            <div class="sm:col-span-5">
                <input type="text" name="description" placeholder="Keterangan singkat (opsional)"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50 focus:bg-white focus:outline-none transition">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl text-white font-bold text-sm transition cursor-pointer" style="background-color: {{ $opTheme['primary'] }};">
                    Simpan
                </button>
            </div>
        </form>
    </div>

    <!-- Collapsible Upload File Form -->
    <div x-show="showUploadModal" x-transition class="thunderbird-card p-5 sm:p-6 space-y-4" style="display: none;">
        <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <h3 class="text-sm sm:text-base font-bold text-slate-900">
                Upload File ke {{ $currentFolder ? '"'.$currentFolder->name.'"' : 'Drive Saya' }}
            </h3>
            <button type="button" @click="showUploadModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer" title="Tutup">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('operator.drive.files.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <input type="hidden" name="archive_folder_id" value="{{ $currentFolder?->id }}">

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                    Pilih File (Bisa Banyak Sekaligus) <span class="text-rose-500">*</span>
                </label>
                <x-shared.file-dropzone
                    input-id="drive_file_upload"
                    name="files[]"
                    :multiple="true"
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt"
                    :required="true"
                    title="Pilih satu atau banyak file sekaligus, atau seret berkas ke sini"
                    button-label="Pilih Banyak File"
                    subtitle="PDF, Word, Excel, PowerPoint, JPG, PNG, TXT • Maks. 20 MB per file"
                    ready-title="File siap diupload"
                    :accent="$opTheme['primary']"
                    :accent-dark="$opTheme['dark']"
                    :bg-tint="$opTheme['bg_tint']"
                    :light-bg="$opTheme['light']"
                    :soft-border="$opTheme['soft_border']" />
                @error('files')
                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                @enderror
                @error('files.*')
                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                @enderror
                @error('file')
                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-6">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Judul File (Opsional)</label>
                    <input type="text" name="title" placeholder="Kosongkan untuk memakai nama file asli"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm bg-slate-50 focus:bg-white focus:outline-none transition">
                </div>
                <div class="sm:col-span-6">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan (Opsional)</label>
                    <input type="text" name="description" placeholder="Keterangan tambahan"
                           class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm bg-slate-50 focus:bg-white focus:outline-none transition">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                <button type="button" @click="showUploadModal = false"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-2 py-2.5 px-5 rounded-xl text-white font-bold text-xs sm:text-sm transition cursor-pointer"
                        style="background-color: {{ $opTheme['primary'] }};">
                    <span>Simpan File</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Breadcrumbs & Search Toolbar -->
    <div class="thunderbird-card p-3.5 sm:px-5 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <nav class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
            <a href="{{ route('operator.drive.index') }}"
               class="px-2.5 py-1 rounded-lg transition"
               style="{{ !$currentFolder ? 'background-color: '.$opTheme['light'].'; color: '.($opTheme['deep'] ?? $opTheme['dark']).';' : 'color: #475569;' }}">
                Drive Saya
            </a>
            @foreach ($breadcrumbs as $crumb)
                <span class="text-slate-300">/</span>
                <a href="{{ route('operator.drive.index', ['folder' => $crumb->id]) }}"
                   class="px-2.5 py-1 rounded-lg hover:bg-slate-50 transition"
                   style="color: {{ $currentFolder && $currentFolder->id === $crumb->id ? ($opTheme['deep'] ?? $opTheme['dark']) : '#475569' }};">
                    {{ $crumb->name }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('operator.drive.index') }}" class="flex items-center gap-2 w-full md:w-80">
            @if ($currentFolder)
                <input type="hidden" name="folder" value="{{ $currentFolder->id }}">
            @endif
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari folder atau file..."
                   class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs focus:outline-none transition">
            <button type="submit" class="px-3.5 py-2 rounded-xl text-white text-xs font-bold cursor-pointer" style="background-color: {{ $opTheme['primary'] }};">
                Cari
            </button>
            @if ($search !== '')
                <a href="{{ route('operator.drive.index', $currentFolder ? ['folder' => $currentFolder->id] : []) }}"
                   class="px-3 py-2 rounded-xl border border-slate-200 text-xs text-slate-600 font-semibold hover:bg-slate-50">Reset</a>
            @endif
        </form>
    </div>

    <!-- Folders Grid -->
    @if ($folders->isNotEmpty())
        <section class="space-y-3">
            <h2 class="text-sm font-bold text-slate-800">Folder ({{ $folders->count() }})</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                @foreach ($folders as $folder)
                    <div class="thunderbird-card p-4 flex flex-col justify-between gap-3">
                        <a href="{{ route('operator.drive.index', ['folder' => $folder->id]) }}" class="flex items-start gap-3 group">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                 style="background-color: {{ $opTheme['light'] }}; color: {{ $opTheme['primary'] }};">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-bold text-slate-900 truncate group-hover:underline">{{ $folder->name }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $folder->files_count }} file &bull; {{ $folder->children_count }} subfolder</p>
                            </div>
                        </a>

                        <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs">
                            <button type="button"
                                    @click="renameFolderId = {{ $folder->id }}; renameFolderAction = @js(route('operator.drive.folders.update', $folder, false)); renameFolderName = @js($folder->name); renameFolderDesc = @js($folder->description ?? '')"
                                    class="font-semibold text-slate-500 hover:text-slate-900 cursor-pointer">
                                Ubah Nama
                            </button>
                            <form method="POST"
                                  action="{{ route('operator.drive.folders.destroy', $folder) }}"
                                  data-confirm="Hapus folder &quot;{{ $folder->name }}&quot; beserta seluruh file di dalamnya?"
                                  data-confirm-title="Hapus Folder"
                                  data-confirm-button="Ya, Hapus"
                                  data-confirm-variant="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-semibold cursor-pointer" style="color: {{ $opTheme['dark'] }};">Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Rename Inline Modal -->
    <div x-show="renameFolderId !== null" x-transition class="thunderbird-card p-5" style="border-color: {{ $opTheme['primary'] }}; display: none;">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Ubah Nama Folder</h3>
        <form :action="renameFolderAction" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
            @csrf
            @method('PUT')
            <div class="sm:col-span-5">
                <input type="text" name="name" x-model="renameFolderName" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm bg-slate-50 focus:bg-white">
            </div>
            <div class="sm:col-span-5">
                <input type="text" name="description" x-model="renameFolderDesc" placeholder="Keterangan (opsional)" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm bg-slate-50 focus:bg-white">
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 py-2 rounded-xl text-white text-xs font-bold cursor-pointer" style="background-color: {{ $opTheme['primary'] }};">Simpan</button>
                <button type="button" @click="renameFolderId = null" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">Batal</button>
            </div>
        </form>
    </div>

    <!-- Files List -->
    <section class="thunderbird-card overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-800">
                Daftar File ({{ $files->count() }})
            </h2>
            <span class="text-xs text-slate-500 font-mono">
                {{ number_format($totalBytes / 1048576, 1) }} MB
            </span>
        </div>

        @if ($files->isEmpty())
            <div class="p-10 text-center text-xs text-slate-500 space-y-1.5">
                <p class="font-bold text-slate-800 text-sm">Belum ada file di sini.</p>
                <p>Klik <strong>Upload File</strong> di atas untuk mulai menyimpan dokumen sekolah.</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($files as $file)
                    <div class="op-hover-row p-4 sm:px-5 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold uppercase border shrink-0"
                                      style="background-color: {{ $opTheme['light'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }}; border-color: {{ $opTheme['soft_border'] }};">
                                    {{ strtoupper($file->file_extension) }}
                                </span>
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ $file->title ?: $file->file_name }}</h3>
                            </div>
                            <p class="text-[11px] text-slate-500 truncate">
                                {{ $file->file_name }} &bull; {{ $file->formatted_file_size }} &bull; {{ $file->created_at->translatedFormat('d M Y, H:i') }}
                                @if ($file->owner)
                                    &bull; Oleh: <strong>{{ $file->owner->name }}</strong>
                                @endif
                                @if ($search !== '' && $file->folder)
                                    &bull; Folder: <strong>{{ $file->folder->name }}</strong>
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button"
                                    @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                        'url' => route('operator.drive.files.preview', $file),
                                        'downloadUrl' => route('operator.drive.files.download', $file),
                                        'name' => $file->title ? $file->title . ' (' . $file->file_name . ')' : $file->file_name,
                                        'extension' => strtolower($file->file_extension ?? pathinfo($file->file_name, PATHINFO_EXTENSION)),
                                    ]) }})"
                                    class="op-hover-border inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                <span>Pratinjau</span>
                            </button>
                            <a href="{{ route('operator.drive.files.download', $file) }}"
                               class="px-3 py-1.5 rounded-xl text-white text-xs font-bold transition hover:opacity-95"
                               style="background-color: {{ $opTheme['primary'] }};">
                                Unduh
                            </a>
                            <form method="POST"
                                  action="{{ route('operator.drive.files.destroy', $file) }}"
                                  data-confirm="Hapus file &quot;{{ $file->title ?: $file->file_name }}&quot;?"
                                  data-confirm-title="Hapus File"
                                  data-confirm-button="Ya, Hapus"
                                  data-confirm-variant="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="op-hover-row px-2.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer" style="color: {{ $opTheme['dark'] }};">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

</div>
@endsection
