@props([
    'name' => 'file',
    'inputId' => 'file_dropzone_' . uniqid(),
    'accept' => '.pdf,.doc,.docx,.txt',
    'multiple' => false,
    'allowFolder' => false,
    'folderButtonLabel' => 'Upload 1 Folder',
    'required' => false,
    'requiredExpr' => null,
    'disabledExpr' => null,
    'title' => 'Pilih file dari perangkat atau seret berkas ke sini',
    'buttonLabel' => 'Telusuri Berkas',
    'subtitle' => 'Format: PDF, DOC, DOCX, atau TXT (Maksimal 20 MB)',
    'readyTitle' => 'File siap dikirim & diproses',
    'accent' => '#2563EB',
    'accentDark' => '#051847',
    'bgTint' => '#F5F8FE',
    'lightBg' => '#EEF4FF',
    'softBorder' => '#B2CCFD',
])

@php
    $allowedExts = array_values(array_filter(array_map(
        static fn (string $ext): string => ltrim(strtolower(trim($ext)), '.'),
        explode(',', $accept)
    )));
@endphp

<div x-data="{
        filesList: [],
        isDragging: false,
        errorMsg: '',
        multiple: {{ $multiple ? 'true' : 'false' }},
        allowFolder: {{ $allowFolder ? 'true' : 'false' }},
        allowedExts: @js($allowedExts),
        _syncing: false,

        formatSize(bytes) {
            if (!bytes && bytes !== 0) {
                return '';
            }
            if (bytes < 1048576) {
                return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            }
            return (bytes / 1048576).toFixed(2) + ' MB';
        },
        getExt(fileName) {
            if (!fileName || !fileName.includes('.')) {
                return 'FILE';
            }
            return fileName.split('.').pop().toUpperCase();
        },
        extClasses(ext) {
            const e = (ext || '').toUpperCase();
            if (e === 'PDF') {
                return 'bg-rose-50 text-rose-700 border-rose-200';
            }
            if (['DOC', 'DOCX'].includes(e)) {
                return 'bg-sky-50 text-sky-700 border-sky-200';
            }
            if (['XLS', 'XLSX'].includes(e)) {
                return 'bg-emerald-50 text-emerald-700 border-emerald-200';
            }
            if (['PPT', 'PPTX'].includes(e)) {
                return 'bg-amber-50 text-amber-700 border-amber-200';
            }
            if (['JPG', 'JPEG', 'PNG', 'WEBP', 'GIF'].includes(e)) {
                return 'bg-violet-50 text-violet-700 border-violet-200';
            }
            return 'bg-slate-100 text-slate-700 border-slate-200';
        },
        isImageExt(ext) {
            return ['JPG', 'JPEG', 'PNG', 'WEBP', 'GIF', 'BMP', 'SVG'].includes((ext || '').toUpperCase());
        },
        isPreviewableExt(ext) {
            const e = (ext || '').toUpperCase();
            return e === 'PDF' || this.isImageExt(e);
        },
        previewLocalFile(item) {
            if (!item || !item.raw) {
                return;
            }
            if (!item.blobUrl) {
                item.blobUrl = URL.createObjectURL(item.raw);
            }
            this.$dispatch('open-file-preview', {
                url: item.blobUrl,
                downloadUrl: '',
                name: item.name,
                extension: item.ext.toLowerCase()
            });
        },
        isValidFile(file) {
            if (!this.allowedExts.length) {
                return true;
            }
            const ext = this.getExt(file.name).toLowerCase();
            return this.allowedExts.includes(ext);
        },
        isIgnoredSystemFile(fileName) {
            const base = (fileName || '').split(/[\\/]/).pop() || '';
            const lower = base.toLowerCase();
            return base.startsWith('.') || base.startsWith('~$') || ['thumbs.db', 'desktop.ini', '.ds_store'].includes(lower);
        },
        extractFolderLabel(file) {
            const rel = file?.webkitRelativePath || file?._relativePath || '';
            if (!rel || !rel.includes('/')) {
                return '';
            }
            const parts = rel.split('/');
            parts.pop();
            return parts.join('/');
        },
        syncInputFiles() {
            const input = this.$refs.fileInput;
            if (!input) {
                return;
            }
            this._syncing = true;
            if (this.filesList.length === 0) {
                input.value = '';
            } else {
                const dt = new DataTransfer();
                this.filesList.forEach(item => dt.items.add(item.raw));
                input.files = dt.files;
            }
            this._syncing = false;
        },
        ingestFiles(fileCollection, append = false, fromFolder = false) {
            const incoming = Array.from(fileCollection || []);
            if (incoming.length === 0) {
                return;
            }

            const valid = [];
            const rejected = [];
            incoming.forEach(f => {
                if (fromFolder && this.isIgnoredSystemFile(f.name)) {
                    return;
                }
                if (this.isValidFile(f)) {
                    valid.push({
                        raw: f,
                        name: f.name,
                        folder: this.extractFolderLabel(f),
                        size: this.formatSize(f.size),
                        ext: this.getExt(f.name)
                    });
                } else {
                    rejected.push(f.name);
                }
            });

            if (fromFolder && valid.length === 0 && rejected.length === 0) {
                this.errorMsg = 'Folder yang dipilih kosong atau tidak memiliki berkas dokumen yang didukung.';
                this.syncInputFiles();
                return;
            }

            if (rejected.length > 0) {
                const previewNames = rejected.slice(0, 3).join(', ') + (rejected.length > 3 ? ', +' + (rejected.length - 3) + ' lainnya' : '');
                this.errorMsg = fromFolder && valid.length > 0
                    ? (valid.length + ' berkas dari folder berhasil dimuat. ' + rejected.length + ' berkas dilewati karena format tidak didukung (' + previewNames + ').')
                    : ('Format berkas tidak didukung (' + previewNames + '). Gunakan format: ' + this.allowedExts.map(e => e.toUpperCase()).join(', ') + '.');
            } else {
                this.errorMsg = '';
            }

            if (valid.length === 0) {
                this.syncInputFiles();
                return;
            }

            if (this.multiple) {
                const base = append ? [...this.filesList] : [];
                valid.forEach(item => {
                    const exists = base.some(b => b.name === item.name && b.folder === item.folder && b.raw.size === item.raw.size);
                    if (!exists) {
                        base.push(item);
                    }
                });
                this.filesList = base;
            } else {
                this.filesList = [valid[0]];
            }

            this.syncInputFiles();
            this.$dispatch('file-selected', {
                file: valid[0]?.raw,
                name: valid[0]?.name,
                ext: (valid[0]?.ext || '').toLowerCase(),
                count: this.filesList.length
            });
        },
        handleChange(event) {
            if (this._syncing) {
                return;
            }
            const files = event.target.files;
            if (!files || files.length === 0) {
                this.syncInputFiles();
                return;
            }
            this.ingestFiles(files, this.multiple && this.filesList.length > 0, false);
        },
        handleFolderChange(event) {
            const files = event.target.files;
            if (!files || files.length === 0) {
                return;
            }
            this.ingestFiles(files, this.multiple && this.filesList.length > 0, true);
            event.target.value = '';
        },
        readEntryRecursively(entry, prefix = '') {
            return new Promise((resolve) => {
                if (!entry) {
                    resolve([]);
                    return;
                }
                if (entry.isFile) {
                    entry.file((file) => {
                        try {
                            file._relativePath = prefix ? (prefix + '/' + file.name) : file.name;
                        } catch (e) {}
                        resolve([file]);
                    }, () => resolve([]));
                    return;
                }
                if (entry.isDirectory) {
                    const reader = entry.createReader();
                    const allEntries = [];
                    const readBatch = () => {
                        reader.readEntries(async (batch) => {
                            if (!batch || batch.length === 0) {
                                const nextPrefix = prefix ? (prefix + '/' + entry.name) : entry.name;
                                const nested = await Promise.all(allEntries.map(child => this.readEntryRecursively(child, nextPrefix)));
                                resolve(nested.flat());
                            } else {
                                allEntries.push(...batch);
                                readBatch();
                            }
                        }, () => resolve([]));
                    };
                    readBatch();
                    return;
                }
                resolve([]);
            });
        },
        async handleDrop(event) {
            this.isDragging = false;
            const dtItems = event.dataTransfer?.items;
            if (this.multiple && dtItems && dtItems.length > 0 && typeof dtItems[0].webkitGetAsEntry === 'function') {
                const entries = [];
                let hasDirectory = false;
                for (let i = 0; i < dtItems.length; i++) {
                    const entry = dtItems[i].webkitGetAsEntry();
                    if (entry) {
                        if (entry.isDirectory) {
                            hasDirectory = true;
                        }
                        entries.push(entry);
                    }
                }
                if (hasDirectory) {
                    const nestedFiles = await Promise.all(entries.map(entry => this.readEntryRecursively(entry)));
                    const flatFiles = nestedFiles.flat();
                    if (flatFiles.length > 0) {
                        this.ingestFiles(flatFiles, this.filesList.length > 0, true);
                    } else {
                        this.errorMsg = 'Folder yang diseret kosong atau tidak dapat dibaca.';
                    }
                    return;
                }
            }
            const files = event.dataTransfer?.files;
            if (!files || files.length === 0) {
                return;
            }
            this.ingestFiles(files, this.multiple && this.filesList.length > 0, false);
        },
        removeFile(index) {
            const removed = this.filesList[index];
            if (removed?.blobUrl) {
                URL.revokeObjectURL(removed.blobUrl);
            }
            this.filesList.splice(index, 1);
            this.errorMsg = '';
            this.syncInputFiles();
            if (this.filesList.length === 0) {
                this.$dispatch('file-cleared');
            } else {
                this.$dispatch('file-selected', {
                    file: this.filesList[0]?.raw,
                    name: this.filesList[0]?.name,
                    ext: (this.filesList[0]?.ext || '').toLowerCase(),
                    count: this.filesList.length
                });
            }
        },
        clearAll() {
            this.filesList.forEach(item => {
                if (item.blobUrl) {
                    URL.revokeObjectURL(item.blobUrl);
                }
            });
            this.filesList = [];
            this.errorMsg = '';
            this.syncInputFiles();
            this.$dispatch('file-cleared');
        },
        openPicker() {
            this.$refs.fileInput?.click();
        },
        openFolderPicker() {
            this.$refs.folderInput?.click();
        }
     }"
     class="space-y-2">

    <div @click="openPicker()"
         @dragover.prevent="isDragging = true"
         @dragenter.prevent="isDragging = true"
         @dragleave.prevent="if (!$el.contains($event.relatedTarget)) { isDragging = false; }"
         @drop.prevent="handleDrop($event)"
         role="button"
         tabindex="0"
         @keydown.enter.prevent="openPicker()"
         @keydown.space.prevent="openPicker()"
         class="relative rounded-xl border-2 border-dashed p-6 text-center transition-all duration-150 cursor-pointer select-none focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-1"
         :class="isDragging
             ? 'border-slate-500 bg-slate-100/90 shadow-sm'
             : (filesList.length > 0
                 ? 'border-emerald-500/80 bg-emerald-50/40 hover:bg-emerald-50/60'
                 : 'border-slate-300 bg-slate-50/60 hover:bg-slate-50 hover:border-slate-400')">

        <input x-ref="fileInput"
               id="{{ $inputId }}"
               name="{{ $name }}"
               type="file"
               @if($multiple) multiple @endif
               @if($disabledExpr) :disabled="{{ $disabledExpr }}" @endif
               @if($requiredExpr) :required="{{ $requiredExpr }}" @elseif($required) required @endif
               accept="{{ $accept }}"
               @change="handleChange($event)"
               class="sr-only">

        @if($allowFolder)
            <input x-ref="folderInput"
                   type="file"
                   webkitdirectory
                   directory
                   multiple
                   @change="handleFolderChange($event)"
                   class="sr-only">
        @endif

        <!-- STATE 1: BELUM ADA FILE -->
        <template x-if="filesList.length === 0">
            <div class="flex flex-col items-center justify-center py-2">
                <div class="w-11 h-11 rounded-lg bg-white border border-slate-200 text-slate-600 shadow-2xs flex items-center justify-center mb-3 transition-transform duration-150"
                     :class="isDragging ? 'scale-110 text-slate-900 border-slate-400' : ''">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                </div>

                <p class="text-sm font-semibold text-slate-800"
                   x-text="isDragging ? 'Lepaskan file di sini untuk mengunggah...' : @js($title)"></p>

                <div class="mt-2.5 flex flex-wrap items-center justify-center gap-2">
                    <button type="button"
                            @click.stop="openPicker()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 shadow-2xs transition hover:bg-slate-50 hover:border-slate-300 cursor-pointer">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span>{{ $buttonLabel }}</span>
                    </button>

                    @if($allowFolder)
                        <button type="button"
                                @click.stop="openFolderPicker()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 shadow-2xs transition hover:bg-slate-50 hover:border-slate-300 cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-amber-500" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z" />
                            </svg>
                            <span>{{ $folderButtonLabel }}</span>
                        </button>
                    @endif
                </div>

                <p class="text-xs text-slate-500 mt-2">
                    {{ $subtitle }}
                </p>
            </div>
        </template>

        <!-- STATE 2: FILE SUDAH DIPILIH / DI-DROP -->
        <template x-if="filesList.length > 0">
            <div class="space-y-3">
                <div class="flex items-center justify-center">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md bg-emerald-600 text-white text-[11px] font-semibold tracking-wide">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span x-text="multiple ? (filesList.length + ' Berkas Siap Diunggah') : @js($readyTitle)"></span>
                    </span>
                </div>

                <!-- Card Daftar Berkas -->
                <div class="mx-auto max-w-xl max-h-64 overflow-y-auto pr-1 space-y-2 text-left">
                    <template x-for="(item, idx) in filesList" :key="idx">
                        <div @click.stop
                             class="flex items-center justify-between gap-3 p-3 rounded-lg bg-white border border-slate-200 shadow-2xs">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="w-9 h-9 rounded-md border flex items-center justify-center shrink-0"
                                     :class="extClasses(item.ext)">
                                    <template x-if="isImageExt(item.ext)">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </template>
                                    <template x-if="!isImageExt(item.ext)">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 3v6h6M9 13h6M9 17h4" />
                                        </svg>
                                    </template>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="text-xs sm:text-sm font-semibold text-slate-800 truncate" x-text="item.name"></p>
                                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold border"
                                              :class="extClasses(item.ext)"
                                              x-text="item.ext"></span>
                                        <span class="text-[11px] font-medium text-slate-500" x-text="item.size"></span>
                                        <template x-if="item.folder">
                                            <span class="px-1.5 py-0.2 rounded bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-semibold truncate max-w-[180px]"
                                                  x-text="item.folder"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <template x-if="isPreviewableExt(item.ext)">
                                    <button type="button"
                                            @click.stop.prevent="previewLocalFile(item)"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition cursor-pointer"
                                            title="Pratinjau isi file sebelum dikirim">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Pratinjau</span>
                                    </button>
                                </template>
                                <template x-if="!multiple">
                                    <button type="button"
                                            @click.stop.prevent="openPicker()"
                                            class="px-2.5 py-1.5 rounded-md bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-medium transition cursor-pointer">
                                        Ganti Berkas
                                    </button>
                                </template>
                                <button type="button"
                                        @click.stop.prevent="removeFile(idx)"
                                        title="Hapus berkas ini"
                                        class="p-1.5 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Bantuan Bawah -->
                <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1 text-xs">
                    <template x-if="multiple">
                        <button type="button"
                                @click.stop.prevent="openPicker()"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-semibold cursor-pointer shadow-2xs">
                            <span>+ Tambah File</span>
                        </button>
                    </template>
                    <template x-if="multiple && allowFolder">
                        <button type="button"
                                @click.stop.prevent="openFolderPicker()"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-semibold cursor-pointer shadow-2xs">
                            <span>+ Tambah Folder</span>
                        </button>
                    </template>
                    <template x-if="!multiple">
                        <span class="text-slate-500 font-normal"
                              x-text="isDragging ? 'Lepaskan berkas di sini...' : 'Klik atau seret file baru untuk mengganti'"></span>
                    </template>
                    <template x-if="multiple && filesList.length > 1">
                        <button type="button"
                                @click.stop.prevent="clearAll()"
                                class="text-rose-600 hover:underline font-semibold cursor-pointer ml-1">
                            Hapus Semua
                        </button>
                    </template>
                </div>
            </div>
        </template>
    </div>

    <!-- Validasi Ekstensi Client-Side -->
    <p x-show="errorMsg !== ''"
       x-text="errorMsg"
       style="display: none;"
       class="text-xs text-rose-600 font-medium"></p>
</div>


