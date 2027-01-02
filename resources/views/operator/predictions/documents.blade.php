@extends('layouts.operator')

@section('title', 'Upload Dokumen Komponen ' . $componentOrder . ' - ' . $prediction->title)
@section('page_title', 'Upload Dokumen Komponen ' . $componentOrder)

@php
    $opUnit = $operator->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opTheme = $opJenjang->themeColors();
    $isRepairMode = $prediction->status === 'calculated';
    $attachedArchiveIds = $componentDocuments->pluck('archive_file_id')->filter()->all();
@endphp

@section('content')
<div class="space-y-6">

    <x-operator.page-header
        :title="$prediction->title"
        subtitle="Upload atau pilih dokumen bukti dari Drive untuk Komponen {{ $componentOrder }}."
        :backUrl="$isRepairMode ? route('operator.predictions.show', $prediction) : route('operator.predictions.index')"
        :backLabel="$isRepairMode ? 'Kembali ke Hasil' : 'Kembali ke Menu Simulasi'"
        :badge="$componentDocuments->count() . ' Berkas Terpasang'" />

    @includeFirst(["operator.{$opJenjang->value}.predictions._stepper", 'operator.predictions._stepper'], ['activePhase' => 'documents'])

    <!-- Active Component Card -->
    <section class="rounded-2xl p-6 text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4"
             style="background: {{ $opTheme['hero_gradient'] ?? $opTheme['dark'] }};">
        <div class="space-y-1.5">
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/20 text-white uppercase tracking-wider inline-block">
                Komponen {{ $componentOrder }} dari {{ $totalComponents }}
            </span>
            <h2 class="text-lg sm:text-xl font-extrabold text-white">{{ $activeComponent->name }}</h2>
            <p class="text-xs text-white/90">Minimal 1 dokumen terpasang untuk lanjut ke pertanyaan.</p>
        </div>
        <div class="px-4 py-2.5 rounded-xl bg-white/15 backdrop-blur-xs text-center shrink-0">
            <span class="block text-2xl font-extrabold text-white leading-none">{{ $componentDocuments->count() }}</span>
            <span class="text-[11px] text-white/85">File Terpasang</span>
        </div>
    </section>

    <!-- Collapsible Checklist -->
    @php
        $uniqueComponentEvidences = $activeComponent->uniqueEvidenceItems($components ?? null);
    @endphp
    <section class="thunderbird-card p-5 space-y-4" x-data="{ showChecklist: true }">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-900">
                Daftar Kebutuhan Bukti &mdash; Komponen {{ $componentOrder }}
            </h3>
            <button type="button" @click="showChecklist = !showChecklist"
                    class="px-3 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition cursor-pointer">
                <span x-text="showChecklist ? 'Sembunyikan' : 'Tampilkan'"></span>
            </button>
        </div>

        <div x-show="showChecklist" x-transition class="space-y-4">
            <!-- Component-level Required Physical Evidence Box (matching Admin Review) -->
            <div class="p-3.5 rounded-xl bg-[#FFFDF5] border border-amber-200/80 space-y-2.5">
                <div class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="text-[10px] font-bold text-amber-900 uppercase tracking-wide">
                        Dokumen Bukti Fisik Komponen {{ $componentOrder }}
                    </span>
                    <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                        {{ count($uniqueComponentEvidences) }} Item
                    </span>
                </div>

                @if (count($uniqueComponentEvidences) > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        @foreach ($uniqueComponentEvidences as $evidenceItem)
                            <div class="flex items-start gap-2 px-2.5 py-2 rounded-lg bg-white border border-amber-200/80 text-xs">
                                <span class="w-4 h-4 rounded bg-amber-100 text-amber-800 text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">
                                    {{ $loop->iteration }}
                                </span>
                                <span class="text-slate-700 font-medium leading-relaxed">{{ $evidenceItem }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-[11px] text-slate-500 italic">
                        {{ $componentOrder > 1
                            ? 'Dokumen bukti fisik pada komponen ini sudah tercakup di komponen sebelumnya.'
                            : 'Belum ada rincian dokumen bukti fisik pada komponen ini.' }}
                    </p>
                @endif
            </div>

            <!-- Criteria List inside Component -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                @foreach ($activeComponent->criteria as $crit)
                    <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 text-xs flex items-start gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold text-white shrink-0 mt-0.5"
                              style="background-color: {{ $opTheme['dark'] }};">
                            {{ $crit->code ?: ('C'.$loop->iteration) }}
                        </span>
                        <span class="font-bold text-slate-900 leading-snug">{{ $crit->title }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Attached Documents -->
    @if ($componentDocuments->isNotEmpty())
        <section class="thunderbird-card overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between"
                 style="background-color: {{ $opTheme['light'] }};">
                <h3 class="text-sm font-bold" style="color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};">
                    Berkas Sudah Terpasang ({{ $componentDocuments->count() }} File)
                </h3>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($componentDocuments as $doc)
                    <div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $doc->status === \App\Enums\DocumentStatus::Revisi ? 'bg-[#FFF0F0]/70' : 'hover:bg-slate-50/70' }}">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold uppercase border"
                                      style="background-color: {{ $opTheme['light'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }}; border-color: {{ $opTheme['soft_border'] }};">
                                    {{ strtoupper($doc->file_extension) }}
                                </span>
                                <span class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ $doc->document_title ?: $doc->file_name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $doc->status->badgeClasses() }}">
                                    {{ $doc->status->label() }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 truncate">
                                {{ $doc->file_name }} &bull; {{ $doc->formatted_file_size }} &bull; {{ $doc->source_type === 'archive' ? 'Dari Drive' : 'Upload Langsung' }}
                            </p>
                            @if ($doc->admin_notes)
                                @php
                                    $isRevNote = $doc->status === \App\Enums\DocumentStatus::Revisi;
                                    $isValidNote = $doc->status === \App\Enums\DocumentStatus::Valid;
                                @endphp
                                <div class="mt-2 p-3.5 rounded-xl border-l-4 space-y-1"
                                     style="{{ $isRevNote
                                        ? 'background-color: #FFF0F0; border-left-color: #DB0000;'
                                        : ($isValidNote
                                            ? 'background-color: #F0FDF4; border-left-color: #16A34A;'
                                            : 'background-color: #FFFBEB; border-left-color: #D97706;') }}">
                                    <p class="text-[11px] font-bold uppercase tracking-wider {{ $isRevNote ? 'text-[#900C0C]' : ($isValidNote ? 'text-emerald-800' : 'text-amber-800') }}">
                                        {{ $isRevNote ? 'Catatan Revisi dari Admin:' : 'Catatan Admin:' }}
                                    </p>
                                    <p class="text-xs sm:text-sm font-medium text-slate-800 leading-relaxed whitespace-pre-line">{{ $doc->admin_notes }}</p>
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                        'url' => route('operator.predictions.document-preview', ['prediction' => $prediction, 'document' => $doc]),
                                        'name' => $doc->file_name,
                                        'extension' => strtolower($doc->file_extension ?? pathinfo($doc->file_name, PATHINFO_EXTENSION)),
                                    ]) }})"
                                    class="op-hover-border px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold text-xs cursor-pointer">
                                Pratinjau
                            </button>

                            <form method="POST"
                                  action="{{ route('operator.predictions.document-destroy', ['prediction' => $prediction, 'document' => $doc]) }}"
                                  data-confirm="Hapus berkas &quot;{{ $doc->file_name }}&quot;?"
                                  data-confirm-title="Hapus Dokumen"
                                  data-confirm-button="Ya, Hapus"
                                  data-confirm-variant="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="op-hover-row px-2.5 py-1.5 rounded-xl text-xs font-bold cursor-pointer" style="color: {{ $opTheme['dark'] }};">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Upload & Drive Picker Form -->
    <form method="POST"
          action="{{ route('operator.predictions.documents.save', $prediction) }}"
          enctype="multipart/form-data"
          x-data="{
              selectedArchiveIds: [],
              openFolderIds: [],
              archiveSearch: '',
              toggleOpenFolder(folderId) {
                  if (this.openFolderIds.includes(folderId)) {
                      this.openFolderIds = this.openFolderIds.filter(id => id !== folderId);
                  } else {
                      this.openFolderIds = [...this.openFolderIds, folderId];
                  }
              },
              isFolderOpen(folderId, searchText = '') {
                  const q = this.archiveSearch.trim().toLowerCase();
                  if (q !== '') {
                      return String(searchText || '').includes(q);
                  }
                  return this.openFolderIds.includes(folderId);
              },
              toggleDriveFolder(unattachedIds) {
                  const strIds = (unattachedIds || []).map(String);
                  if (strIds.length === 0) return;
                  const allSelected = strIds.every(id => this.selectedArchiveIds.includes(id));
                  if (allSelected) {
                      this.selectedArchiveIds = this.selectedArchiveIds.filter(id => !strIds.includes(id));
                  } else {
                      this.selectedArchiveIds = Array.from(new Set([...this.selectedArchiveIds, ...strIds]));
                  }
              },
              isFolderFullySelected(unattachedIds) {
                  const strIds = (unattachedIds || []).map(String);
                  return strIds.length > 0 && strIds.every(id => this.selectedArchiveIds.includes(id));
              },
              isFolderPartiallySelected(unattachedIds) {
                  const strIds = (unattachedIds || []).map(String);
                  const count = strIds.filter(id => this.selectedArchiveIds.includes(id)).length;
                  return count > 0 && count < strIds.length;
              },
              countSelectedInFolder(unattachedIds) {
                  const strIds = (unattachedIds || []).map(String);
                  return strIds.filter(id => this.selectedArchiveIds.includes(id)).length;
              }
          }"
          class="space-y-6">
        @csrf
        <input type="hidden" name="component_order" value="{{ $componentOrder }}">

        <div class="thunderbird-card p-5 sm:p-7 space-y-6">
            <h3 class="text-base sm:text-lg font-extrabold text-slate-900 border-b border-slate-100 pb-3">
                {{ $componentDocuments->isNotEmpty() ? 'Tambah Berkas Komponen '.$componentOrder : 'Upload Berkas Komponen '.$componentOrder }}
            </h3>

            <!-- Source 1: Device (Multiple Files or Whole Folder) -->
            <div class="space-y-3">
                <label class="block text-xs font-bold text-slate-800">
                    1. Pilih Banyak File atau Upload 1 Folder dari Komputer / HP
                </label>

                <x-shared.file-dropzone
                    input-id="prediction_files_upload"
                    name="files[]"
                    :multiple="true"
                    :allow-folder="true"
                    folder-button-label="Upload 1 Folder"
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt"
                    :title="'Pilih banyak file sekaligus, pilih 1 folder penuh, atau seret ke sini'"
                    button-label="Pilih Banyak File"
                    subtitle="Bisa pilih banyak file sekaligus atau kirim 1 folder berisi berkas (PDF, Office, JPG/PNG, TXT • Maks. 20 MB/file)"
                    :accent="$opTheme['primary']"
                    :accent-dark="$opTheme['dark']"
                    :bg-tint="$opTheme['bg_tint']"
                    :light-bg="$opTheme['light']"
                    :soft-border="$opTheme['soft_border']" />

                @error('files.*')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Judul Dokumen (Opsional)</label>
                        <input type="text" name="document_title"
                               placeholder="Kosongkan untuk pakai nama file"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm bg-slate-50 focus:bg-white focus:outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Keterangan (Opsional)</label>
                        <input type="text" name="description"
                               placeholder="Catatan tambahan"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm bg-slate-50 focus:bg-white focus:outline-none transition">
                    </div>
                </div>
            </div>

            <!-- Source 2: Drive Archive -->
            <div class="pt-4 border-t border-slate-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800">
                        <span>2. Atau Pilih dari Drive Sekolah ({{ $archiveFiles->count() }} File)</span>
                        <span x-show="selectedArchiveIds.length > 0"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white"
                              style="background-color: {{ $opTheme['primary'] }};"
                              x-text="selectedArchiveIds.length + ' dipilih'"></span>
                    </label>
                    @if ($archiveFiles->isNotEmpty())
                        <input type="text"
                               x-model="archiveSearch"
                               placeholder="Cari folder atau file di Drive..."
                               class="w-full sm:w-64 px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs bg-slate-50 focus:bg-white focus:outline-none transition">
                    @endif
                </div>

                @if ($archiveFiles->isEmpty())
                    <div class="p-4 rounded-xl border text-xs flex items-center justify-between gap-2"
                         style="background-color: {{ $opTheme['light'] }}; border-color: {{ $opTheme['soft_border'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};">
                        <span>Drive Sekolah Anda masih kosong.</span>
                        <a href="{{ route('operator.drive.index') }}" class="font-bold underline shrink-0">Buka Drive</a>
                    </div>
                @else
                    @php
                        $treeFolders = $driveTree['folders'] ?? [];
                        $rootDriveFiles = $driveTree['root_files'] ?? collect();
                    @endphp
                    <div class="max-h-96 overflow-y-auto divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
                        @if (!empty($treeFolders))
                            @include('operator.predictions._drive-folder-tree', [
                                'folderNodes' => $treeFolders,
                                'depth' => 0,
                                'opTheme' => $opTheme,
                                'attachedArchiveIds' => $attachedArchiveIds,
                            ])
                        @endif

                        @foreach ($rootDriveFiles as $af)
                            @php
                                $isAlreadyOnComp = in_array($af->id, $attachedArchiveIds, true);
                                $searchHaystack = strtolower(trim(($af->title ?? '').' '.$af->file_name));
                                $afPreviewPayload = \Illuminate\Support\Js::from([
                                    'url' => route('operator.drive.files.preview', $af),
                                    'downloadUrl' => route('operator.drive.files.download', $af),
                                    'name' => $af->title ? $af->title.' ('.$af->file_name.')' : $af->file_name,
                                    'extension' => strtolower($af->file_extension ?? pathinfo($af->file_name, PATHINFO_EXTENSION)),
                                ]);
                            @endphp
                            <div x-show="archiveSearch.trim() === '' || {{ \Illuminate\Support\Js::from($searchHaystack) }}.includes(archiveSearch.trim().toLowerCase())"
                                 class="op-hover-row p-3 sm:px-4 flex items-center justify-between gap-3 transition">
                                <label class="flex items-center gap-3 min-w-0 flex-1 {{ $isAlreadyOnComp ? 'opacity-60' : 'cursor-pointer' }}">
                                    <input type="checkbox"
                                           name="archive_ids[]"
                                           value="{{ $af->id }}"
                                           x-model="selectedArchiveIds"
                                           @disabled($isAlreadyOnComp)
                                           class="w-4 h-4 rounded border-slate-300 cursor-pointer shrink-0"
                                           style="accent-color: {{ $opTheme['primary'] }};">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-mono font-bold uppercase border"
                                                  style="background-color: {{ $opTheme['light'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }}; border-color: {{ $opTheme['soft_border'] }};">
                                                {{ strtoupper($af->file_extension) }}
                                            </span>
                                            <span class="text-xs font-bold text-slate-900 truncate">{{ $af->title ?: $af->file_name }}</span>
                                            @if ($isAlreadyOnComp)
                                                <span class="px-2 py-0.2 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    Terpasang
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $af->file_name }} &bull; {{ $af->formatted_file_size }}</p>
                                    </div>
                                </label>

                                <button type="button"
                                        @click="$dispatch('open-file-preview', {{ $afPreviewPayload }})"
                                        class="op-hover-border px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold text-xs shrink-0 cursor-pointer">
                                    Pratinjau
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Bottom Action Bar -->
        <div class="thunderbird-card p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sticky bottom-4 z-20 bg-white/95 backdrop-blur-md shadow-lg">
            <p class="text-xs font-bold text-slate-800">
                Komponen {{ $componentOrder }} dari {{ $totalComponents }} &bull; {{ $componentDocuments->count() }} File
            </p>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if ($isRepairMode)
                    <button type="submit"
                            name="after_action"
                            value="recalculate"
                            class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm transition cursor-pointer">
                        Simpan &amp; Hitung Ulang
                    </button>
                @endif

                <button type="submit"
                        name="after_action"
                        value="stay"
                        class="px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition cursor-pointer">
                    Simpan Saja
                </button>

                <button type="submit"
                        name="after_action"
                        value="next"
                        class="px-5 py-2.5 rounded-xl text-white font-bold text-xs sm:text-sm shadow-sm transition cursor-pointer hover:opacity-95"
                        style="background-color: {{ $opTheme['primary'] }};">
                    Lanjut ke Pertanyaan &rarr;
                </button>
            </div>
        </div>
    </form>

</div>
@endsection
