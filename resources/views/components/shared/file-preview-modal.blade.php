@php
    $previewAccent = $accent ?? '#009FE3';
    $previewDark = $accentDark ?? '#0B4274';
@endphp

<!-- Global In-System File & Photo Preview Modal (No New Tabs) -->
<div x-data="{
        isOpen: false,
        url: '',
        downloadUrl: '',
        name: 'Pratinjau Berkas',
        extension: '',
        zoom: 1,
        rotateDeg: 0,
        loading: false,
        errorMsg: '',
        structured: null,
        activeSheet: 0,

        isImage() {
            return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].includes(this.extension);
        },
        isPdf() {
            return this.extension === 'pdf';
        },
        openPreview(detail) {
            if (!detail || !detail.url) {
                return;
            }

            this.url = detail.url;
            if (Object.prototype.hasOwnProperty.call(detail, 'downloadUrl')) {
                this.downloadUrl = detail.downloadUrl || '';
            } else {
                this.downloadUrl = this.url.startsWith('blob:')
                    ? ''
                    : (this.url + (this.url.includes('?') ? '&' : '?') + 'download=1');
            }
            this.name = detail.name || 'Pratinjau Berkas';
            let ext = (detail.extension || '').toLowerCase().replace('.', '');
            if (!ext && this.name.includes('.')) {
                ext = this.name.split('.').pop().toLowerCase();
            }
            this.extension = ext;
            this.zoom = 1;
            this.rotateDeg = 0;
            this.loading = false;
            this.errorMsg = '';
            this.structured = null;
            this.activeSheet = 0;
            this.isOpen = true;

            if (!this.isImage() && !this.isPdf()) {
                if (this.url.startsWith('blob:')) {
                    this.errorMsg = 'Pratinjau dokumen Office belum tersimpan tersedia setelah file diunggah.';
                } else {
                    this.fetchStructured();
                }
            }
        },
        async fetchStructured() {
            this.loading = true;
            this.errorMsg = '';
            try {
                const targetUrl = this.url + (this.url.includes('?') ? '&' : '?') + 'structured=1';
                const res = await fetch(targetUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                this.structured = await res.json();
            } catch (e) {
                this.errorMsg = 'Gagal memuat pratinjau isi dokumen di dalam sistem.';
            } finally {
                this.loading = false;
            }
        },
        close() {
            this.isOpen = false;
            this.url = '';
            this.downloadUrl = '';
            this.structured = null;
            this.errorMsg = '';
            this.loading = false;
            this.zoom = 1;
            this.rotateDeg = 0;
        }
     }"
     @open-file-preview.window="openPreview($event.detail)"
     @keydown.escape.window="if (isOpen) { close(); }"
     x-show="isOpen"
     x-transition.opacity.duration.200ms
     class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-5 bg-slate-900/65 backdrop-blur-xs"
     style="display: none;"
     role="dialog"
     aria-modal="true"
     aria-label="Pratinjau Berkas dalam Sistem">

    <div @click.outside="close()"
         class="w-full max-w-5xl max-h-[92vh] bg-white rounded-xl shadow-xl border border-slate-200 flex flex-col overflow-hidden">

        <!-- Modal Header -->
        <div class="px-4 sm:px-6 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase tracking-wider text-white shrink-0"
                      style="background-color: {{ $previewDark }};"
                      x-text="extension ? extension.toUpperCase() : 'FILE'"></span>
                <div class="min-w-0">
                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 truncate" x-text="name"></h3>
                    <p class="text-[11px] text-slate-500">Pratinjau langsung di dalam sistem SIAKRE</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <!-- Zoom & Rotate Toolbar for Photos/Images -->
                <template x-if="isImage()">
                    <div class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-lg bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                        <button type="button" @click="zoom = Math.max(0.5, +(zoom - 0.25).toFixed(2))"
                                class="w-6 h-6 rounded hover:bg-slate-200 flex items-center justify-center cursor-pointer" title="Perkecil">-</button>
                        <button type="button" @click="zoom = 1; rotateDeg = 0;"
                                class="px-1.5 text-[11px] hover:bg-slate-200 rounded cursor-pointer" x-text="Math.round(zoom * 100) + '%'" title="Reset Tampilan"></button>
                        <button type="button" @click="zoom = Math.min(3, +(zoom + 0.25).toFixed(2))"
                                class="w-6 h-6 rounded hover:bg-slate-200 flex items-center justify-center cursor-pointer" title="Perbesar">+</button>
                        <span class="h-3.5 w-px bg-slate-200 mx-0.5"></span>
                        <button type="button" @click="rotateDeg = (rotateDeg + 90) % 360"
                                class="px-1.5 h-6 rounded hover:bg-slate-200 flex items-center gap-1 text-[11px] cursor-pointer" title="Putar Foto 90°">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span class="hidden sm:inline">Putar</span>
                        </button>
                    </div>
                </template>

                <template x-if="downloadUrl">
                    <a :href="downloadUrl"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-white text-xs font-semibold shadow-2xs transition"
                       style="background-color: {{ $previewAccent }};">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Unduh</span>
                    </a>
                </template>

                <button type="button"
                        @click="close()"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span class="hidden sm:inline">Tutup</span>
                </button>
            </div>
        </div>

        <!-- Modal Body -->
        <div class="flex-1 overflow-auto bg-slate-100/85 relative min-h-[320px]">
            <!-- In-System PDF Inline Viewer (Direct Native Multi-page, Zoom, Search without Extra Tabs) -->
            <template x-if="isOpen && isPdf()">
                <div class="w-full h-[76vh] bg-white relative">
                    <iframe :src="url"
                            class="w-full h-full border-0 bg-white block"
                            title="Pratinjau Dokumen PDF Dalam Sistem"></iframe>
                </div>
            </template>

            <!-- Photo / Image Inline Viewer (Scroll-safe Zoom & Rotate) -->
            <template x-if="isOpen && isImage() && !errorMsg">
                <div class="w-full h-[76vh] overflow-auto p-4 sm:p-6 bg-slate-100/90 flex">
                    <div class="m-auto flex items-center justify-center">
                        <img :src="url"
                             :alt="name"
                             x-on:error="errorMsg = 'Foto/gambar tidak dapat dimuat di browser.'"
                             :style="(zoom === 1 ? 'max-height: 68vh; max-width: 100%;' : 'width: ' + Math.round(zoom * 650) + 'px; max-width: none;') + (rotateDeg ? ' transform: rotate(' + rotateDeg + 'deg);' : '')"
                             class="object-contain rounded-2xl shadow-md bg-white transition-all duration-150">
                    </div>
                </div>
            </template>

            <!-- Structured / Non-native File Viewer & Fallback -->
            @include('components.shared.structured-preview-body', ['accent' => $previewAccent, 'dark' => $previewDark])
        </div>
    </div>
</div>
