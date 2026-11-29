@props([
    'urlExpr' => "''",
    'activeExpr' => 'true',
    'downloadUrlExpr' => "''",
    'accent' => '#009FE3',
    'accentDark' => '#0B4274',
    'heightClass' => 'h-[76vh]',
])

@once
    <script>
        window.__siakrePdfState = window.__siakrePdfState || new WeakMap();
        window.siakreLoadPdfJs = window.siakreLoadPdfJs || function () {
            if (window.pdfjsLib) {
                if (!window.pdfjsLib.GlobalWorkerOptions.workerSrc) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
                }
                return Promise.resolve(window.pdfjsLib);
            }

            if (window.__siakrePdfJsPromise) {
                return window.__siakrePdfJsPromise;
            }

            window.__siakrePdfJsPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js';
                script.async = true;

                const timer = setTimeout(() => {
                    window.__siakrePdfJsPromise = null;
                    reject(new Error('PDF.js timeout'));
                }, 7000);

                script.onload = () => {
                    clearTimeout(timer);
                    if (window.pdfjsLib) {
                        window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
                        resolve(window.pdfjsLib);
                    } else {
                        window.__siakrePdfJsPromise = null;
                        reject(new Error('pdfjsLib missing'));
                    }
                };

                script.onerror = () => {
                    clearTimeout(timer);
                    window.__siakrePdfJsPromise = null;
                    reject(new Error('PDF.js script failed'));
                };

                document.head.appendChild(script);
            });

            return window.__siakrePdfJsPromise;
        };
    </script>
@endonce

<div x-data="{
        pdfMode: 'pages',
        pdfLoading: false,
        pdfError: '',
        pdfFallback: false,
        totalPages: 0,
        currentPage: 1,
        jumpInput: 1,
        zoom: 1,
        textLoading: false,
        textLoaded: false,
        textPages: [],
        copiedAll: false,
        accent: @js($accent),
        accentDark: @js($accentDark),

        get currentUrl() {
            return ({{ $urlExpr }}) || '';
        },
        get currentActive() {
            return Boolean({{ $activeExpr }});
        },
        get currentDownloadUrl() {
            return ({{ $downloadUrlExpr }}) || '';
        },
        getState() {
            let st = window.__siakrePdfState.get(this.$el);
            if (!st) {
                st = {
                    doc: null,
                    observer: null,
                    renderTasks: new Map(),
                    renderedScale: new Map(),
                    rendering: new Set(),
                    token: 0,
                    loadedUrl: ''
                };
                window.__siakrePdfState.set(this.$el, st);
            }
            return st;
        },
        init() {
            this.$watch('currentActive', (val) => {
                if (val && this.currentUrl) {
                    this.$nextTick(() => this.loadPdf());
                } else if (!val) {
                    this.cleanupPdf();
                }
            });
            this.$watch('currentUrl', (val) => {
                if (this.currentActive && val) {
                    this.$nextTick(() => this.loadPdf(true));
                } else if (!val) {
                    this.cleanupPdf();
                }
            });
            if (this.currentActive && this.currentUrl) {
                this.$nextTick(() => this.loadPdf());
            }
        },
        destroy() {
            this.cleanupPdf();
        },
        cleanupPdf() {
            const st = this.getState();
            st.token++;
            if (st.observer) {
                st.observer.disconnect();
                st.observer = null;
            }
            st.renderTasks.forEach((task) => {
                try { task.cancel(); } catch (_) {}
            });
            st.renderTasks.clear();
            st.renderedScale.clear();
            st.rendering.clear();
            if (st.doc) {
                try { st.doc.destroy(); } catch (_) {}
                st.doc = null;
            }
            st.loadedUrl = '';
            if (this.$refs.pagesHost) {
                this.$refs.pagesHost.innerHTML = '';
            }
            this.totalPages = 0;
            this.currentPage = 1;
            this.jumpInput = 1;
            this.pdfMode = 'pages';
            this.pdfError = '';
            this.pdfFallback = false;
            this.pdfLoading = false;
            this.textLoading = false;
            this.textLoaded = false;
            this.textPages = [];
        },
        async loadPdf(force = false) {
            const url = this.currentUrl;
            if (!url || !this.currentActive) {
                return;
            }
            const st = this.getState();
            if (!force && st.loadedUrl === url && st.doc) {
                return;
            }

            this.cleanupPdf();
            const token = st.token;
            this.pdfLoading = true;
            this.pdfError = '';
            this.pdfFallback = false;

            try {
                const pdfjsLib = await window.siakreLoadPdfJs();
                if (token !== st.token || !this.currentActive) {
                    return;
                }

                const loadingTask = pdfjsLib.getDocument({
                    url: url,
                    withCredentials: !url.startsWith('blob:')
                });

                const doc = await loadingTask.promise;
                if (token !== st.token || !this.currentActive) {
                    try { doc.destroy(); } catch (_) {}
                    return;
                }

                st.doc = doc;
                st.loadedUrl = url;
                this.totalPages = doc.numPages;
                this.currentPage = 1;
                this.jumpInput = 1;
                this.pdfLoading = false;

                await this.$nextTick();
                await this.buildPagePlaceholders(token);
            } catch (err) {
                if (token !== st.token) {
                    return;
                }
                console.warn('SIAKRE PDF.js fallback:', err);
                this.pdfLoading = false;
                this.pdfFallback = true;
            }
        },
        async buildPagePlaceholders(token) {
            const st = this.getState();
            const host = this.$refs.pagesHost;
            const scrollEl = this.$refs.scrollBox;
            if (!st.doc || !host || !scrollEl || token !== st.token) {
                return;
            }

            host.innerHTML = '';
            const firstPage = await st.doc.getPage(1);
            if (token !== st.token) {
                return;
            }
            const firstVp = firstPage.getViewport({ scale: 1 });
            const containerWidth = Math.max(280, (scrollEl.clientWidth || 720) - 36);
            const fitScale = Math.min(1.8, containerWidth / firstVp.width);
            const estW = Math.floor(firstVp.width * fitScale * this.zoom);
            const estH = Math.floor(firstVp.height * fitScale * this.zoom);

            for (let p = 1; p <= st.doc.numPages; p++) {
                const card = document.createElement('div');
                card.dataset.page = String(p);
                card.className = 'mx-auto bg-white rounded-2xl shadow-md border border-slate-200/90 overflow-hidden flex flex-col items-center';

                const header = document.createElement('div');
                header.className = 'w-full px-3.5 py-1.5 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] font-bold text-slate-500';
                header.innerHTML = '<span>Halaman ' + p + ' dari ' + st.doc.numPages + '</span>';

                const stage = document.createElement('div');
                stage.className = 'relative flex items-center justify-center bg-white';
                stage.style.width = estW + 'px';
                stage.style.minHeight = estH + 'px';

                const canvas = document.createElement('canvas');
                canvas.className = 'block';
                stage.appendChild(canvas);

                card.appendChild(header);
                card.appendChild(stage);
                host.appendChild(card);
            }

            if (st.observer) {
                st.observer.disconnect();
            }

            st.observer = new IntersectionObserver((entries) => {
                if (token !== st.token) {
                    return;
                }
                let bestRatio = 0;
                let bestPage = null;

                entries.forEach((entry) => {
                    const pNum = parseInt(entry.target.dataset.page || '0', 10);
                    if (!pNum) {
                        return;
                    }
                    if (entry.isIntersecting) {
                        this.renderPage(pNum, token);
                        if (entry.intersectionRatio > bestRatio) {
                            bestRatio = entry.intersectionRatio;
                            bestPage = pNum;
                        }
                    }
                });

                if (bestPage !== null) {
                    this.currentPage = bestPage;
                    this.jumpInput = bestPage;
                }
            }, {
                root: scrollEl,
                rootMargin: '650px 0px',
                threshold: [0.05, 0.25, 0.55]
            });

            host.querySelectorAll('[data-page]').forEach((el) => st.observer.observe(el));

            this.renderPage(1, token);
            if (st.doc.numPages >= 2) {
                this.renderPage(2, token);
            }
        },
        async renderPage(pageNum, token) {
            const st = this.getState();
            const host = this.$refs.pagesHost;
            const scrollEl = this.$refs.scrollBox;
            if (!st.doc || !host || !scrollEl || token !== st.token) {
                return;
            }

            const targetZoom = Number(this.zoom.toFixed(2));
            if (st.renderedScale.get(pageNum) === targetZoom || st.rendering.has(pageNum)) {
                return;
            }

            const card = host.querySelector('[data-page=\x22' + pageNum + '\x22]');
            if (!card) {
                return;
            }
            const stage = card.children[1];
            const canvas = card.querySelector('canvas');
            if (!stage || !canvas) {
                return;
            }

            st.rendering.add(pageNum);
            try {
                const page = await st.doc.getPage(pageNum);
                if (token !== st.token) {
                    return;
                }

                const baseVp = page.getViewport({ scale: 1 });
                const containerWidth = Math.max(280, (scrollEl.clientWidth || 720) - 36);
                const fitScale = Math.min(1.8, containerWidth / baseVp.width);
                const cssScale = fitScale * this.zoom;
                const dpr = Math.min(window.devicePixelRatio || 1, 2);

                const cssVp = page.getViewport({ scale: cssScale });
                const renderVp = page.getViewport({ scale: cssScale * dpr });

                const cssW = Math.floor(cssVp.width);
                const cssH = Math.floor(cssVp.height);

                stage.style.width = cssW + 'px';
                stage.style.minHeight = cssH + 'px';

                canvas.width = Math.floor(renderVp.width);
                canvas.height = Math.floor(renderVp.height);
                canvas.style.width = cssW + 'px';
                canvas.style.height = cssH + 'px';

                const prevTask = st.renderTasks.get(pageNum);
                if (prevTask) {
                    try { prevTask.cancel(); } catch (_) {}
                }

                const ctx = canvas.getContext('2d');
                const task = page.render({ canvasContext: ctx, viewport: renderVp });
                st.renderTasks.set(pageNum, task);
                await task.promise;

                if (token === st.token) {
                    st.renderedScale.set(pageNum, targetZoom);
                }
            } catch (err) {
                if (err?.name !== 'RenderingCancelledException') {
                    console.warn('Render PDF page error:', pageNum, err);
                }
            } finally {
                st.rendering.delete(pageNum);
            }
        },
        setZoom(newZoom) {
            const clamped = Math.min(2.5, Math.max(0.5, Number(newZoom.toFixed(2))));
            if (clamped === this.zoom) {
                return;
            }
            this.zoom = clamped;
            const st = this.getState();
            st.renderedScale.clear();
            const token = st.token;

            if (this.$refs.pagesHost) {
                const start = Math.max(1, this.currentPage - 1);
                const end = Math.min(this.totalPages, this.currentPage + 2);
                for (let p = start; p <= end; p++) {
                    this.renderPage(p, token);
                }
            }
        },
        scrollToPage(pageNum) {
            const n = Math.min(this.totalPages, Math.max(1, parseInt(pageNum || '1', 10) || 1));
            this.currentPage = n;
            this.jumpInput = n;
            const card = this.$refs.pagesHost?.querySelector('[data-page=\x22' + n + '\x22]');
            if (card) {
                card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                this.renderPage(n, this.getState().token);
            }
        },
        async switchMode(mode) {
            this.pdfMode = mode;
            if (mode === 'text' && !this.textLoaded && !this.textLoading) {
                await this.extractTextPages();
            }
        },
        async extractTextPages() {
            const st = this.getState();
            const token = st.token;
            this.textLoading = true;
            const pagesOut = [];

            try {
                if (st.doc) {
                    for (let i = 1; i <= st.doc.numPages; i++) {
                        if (token !== st.token) {
                            return;
                        }
                        const page = await st.doc.getPage(i);
                        const tc = await page.getTextContent();
                        let lines = [];
                        let curLine = '';
                        let lastY = null;

                        (tc.items || []).forEach((item) => {
                            const str = item.str || '';
                            const y = item.transform ? item.transform[5] : null;
                            if (lastY !== null && y !== null && Math.abs(y - lastY) > 4) {
                                if (curLine.trim() !== '') {
                                    lines.push(curLine.trimEnd());
                                }
                                curLine = str;
                            } else {
                                curLine += (curLine && str && !curLine.endsWith(' ') && !str.startsWith(' ') ? ' ' : '') + str;
                            }
                            if (item.hasEOL) {
                                if (curLine.trim() !== '') {
                                    lines.push(curLine.trimEnd());
                                }
                                curLine = '';
                                lastY = null;
                            } else {
                                lastY = y;
                            }
                        });
                        if (curLine.trim() !== '') {
                            lines.push(curLine.trimEnd());
                        }

                        pagesOut.push({
                            number: i,
                            text: lines.join('\n').trim()
                        });
                    }
                }

                const hasAnyClientText = pagesOut.some(p => p.text !== '');
                if (!hasAnyClientText && this.currentUrl && !this.currentUrl.startsWith('blob:')) {
                    try {
                        const sep = this.currentUrl.includes('?') ? '&' : '?';
                        const res = await fetch(this.currentUrl + sep + 'pdf_text=1', {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin'
                        });
                        if (res.ok) {
                            const data = await res.json();
                            if (data.has_text && data.text) {
                                this.textPages = [{ number: 1, text: data.text, isCombined: true }];
                                this.textLoaded = true;
                                return;
                            }
                        }
                    } catch (_) {}
                }

                this.textPages = pagesOut;
                this.textLoaded = true;
            } finally {
                this.textLoading = false;
            }
        },
        async copyAllText() {
            const combined = this.textPages
                .filter(p => p.text)
                .map(p => (p.isCombined ? '' : '--- Halaman ' + p.number + ' ---\n') + p.text)
                .join('\n\n');
            if (!combined) {
                return;
            }
            try {
                await navigator.clipboard.writeText(combined);
                this.copiedAll = true;
                setTimeout(() => { this.copiedAll = false; }, 2000);
            } catch (_) {}
        }
     }"
     class="flex flex-col {{ $heightClass }} bg-slate-100/90">

    <!-- PDF Controls Sub-Toolbar (when PDF.js active) -->
    <template x-if="!pdfFallback && (totalPages > 0 || pdfLoading)">
        <div class="px-3 sm:px-5 py-2 bg-white border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <!-- Mode Switch: Visual PDF vs Teks Asli -->
            <div class="inline-flex items-center p-0.5 rounded-xl bg-slate-100 border border-slate-200 text-[11px] font-bold">
                <button type="button"
                        @click="switchMode('pages')"
                        :class="pdfMode === 'pages' ? 'bg-white text-slate-800 shadow-2xs' : 'text-slate-500 hover:text-slate-700'"
                        class="px-2.5 py-1 rounded-lg transition cursor-pointer">
                    Tampilan PDF
                </button>
                <button type="button"
                        @click="switchMode('text')"
                        :class="pdfMode === 'text' ? 'bg-white text-slate-800 shadow-2xs' : 'text-slate-500 hover:text-slate-700'"
                        class="px-2.5 py-1 rounded-lg transition cursor-pointer">
                    Teks Tulisan
                </button>
            </div>

            <!-- Pagination Controls -->
            <template x-if="pdfMode === 'pages' && totalPages > 0">
                <div class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700">
                    <button type="button"
                            @click="scrollToPage(currentPage - 1)"
                            :disabled="currentPage <= 1"
                            class="w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 flex items-center justify-center cursor-pointer"
                            title="Halaman Sebelumnya">
                        &lsaquo;
                    </button>
                    <div class="inline-flex items-center gap-1 text-[11px]">
                        <span class="text-slate-500 hidden sm:inline">Hal.</span>
                        <input type="number"
                               min="1"
                               :max="totalPages"
                               x-model.number="jumpInput"
                               @keydown.enter.prevent="scrollToPage(jumpInput)"
                               @change="scrollToPage(jumpInput)"
                               class="w-12 px-1.5 py-1 text-center rounded-lg border border-slate-200 bg-slate-50 text-xs font-extrabold text-slate-800">
                        <span class="text-slate-500">/ <span x-text="totalPages"></span></span>
                    </div>
                    <button type="button"
                            @click="scrollToPage(currentPage + 1)"
                            :disabled="currentPage >= totalPages"
                            class="w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 disabled:opacity-40 flex items-center justify-center cursor-pointer"
                            title="Halaman Berikutnya">
                        &rsaquo;
                    </button>
                </div>
            </template>

            <!-- Zoom Controls (in pages mode) or Copy Text button (in text mode) -->
            <div class="flex items-center gap-1.5">
                <template x-if="pdfMode === 'pages' && totalPages > 0">
                    <div class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700">
                        <button type="button" @click="setZoom(zoom - 0.25)" class="w-6 h-6 rounded-lg hover:bg-white cursor-pointer" title="Perkecil">-</button>
                        <button type="button" @click="setZoom(1)" class="px-1.5 text-[11px] hover:bg-white rounded-md cursor-pointer" x-text="Math.round(zoom * 100) + '%'" title="Sesuaikan Lebar"></button>
                        <button type="button" @click="setZoom(zoom + 0.25)" class="w-6 h-6 rounded-lg hover:bg-white cursor-pointer" title="Perbesar">+</button>
                    </div>
                </template>
                <template x-if="pdfMode === 'text' && textPages.some(p => p.text)">
                    <button type="button"
                            @click="copyAllText()"
                            class="px-3 py-1 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700 transition cursor-pointer"
                            x-text="copiedAll ? '✓ Teks Tersalin!' : 'Salin Semua Teks'"></button>
                </template>
            </div>
        </div>
    </template>

    <!-- Loading PDF Spinner -->
    <template x-if="pdfLoading">
        <div class="flex-1 flex flex-col items-center justify-center py-16 px-6 text-center">
            <div class="w-10 h-10 rounded-full border-4 border-slate-200 animate-spin mb-3"
                 style="border-top-color: {{ $accent }};"></div>
            <p class="text-xs font-bold text-slate-600">Memuat seluruh halaman PDF di dalam sistem...</p>
        </div>
    </template>

    <!-- Multi-Page PDF Canvas Scroll Box -->
    <div x-ref="scrollBox"
         x-show="!pdfLoading && !pdfFallback && pdfMode === 'pages'"
         class="flex-1 overflow-auto p-3 sm:p-5">
        <div x-ref="pagesHost" class="space-y-4"></div>
    </div>

    <!-- Selectable Text Mode ("PDF Asli Tulisan") -->
    <div x-show="!pdfLoading && !pdfFallback && pdfMode === 'text'"
         style="display: none;"
         class="flex-1 overflow-auto p-4 sm:p-6 space-y-4">
        <template x-if="textLoading">
            <div class="flex flex-col items-center justify-center py-16 text-center">
                <div class="w-8 h-8 rounded-full border-4 border-slate-200 animate-spin mb-2.5"
                     style="border-top-color: {{ $accent }};"></div>
                <p class="text-xs font-bold text-slate-600">Membaca lapisan tulisan dari setiap halaman PDF...</p>
            </div>
        </template>

        <template x-if="!textLoading && textLoaded && !textPages.some(p => p.text)">
            <div class="max-w-lg mx-auto my-8 bg-white rounded-2xl border border-amber-200 p-6 text-center space-y-2.5 shadow-xs">
                <span class="inline-flex px-3 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                    PDF Berisi Gambar / Hasil Scan
                </span>
                <p class="text-xs sm:text-sm font-bold text-slate-800">
                    Dokumen PDF ini tidak memiliki layer teks tulisan yang dapat disalin.
                </p>
                <p class="text-xs text-slate-500">
                    Anda tetap dapat membaca seluruh <strong x-text="totalPages"></strong> halamannya secara visual pada tab <strong>Tampilan PDF</strong>.
                </p>
                <button type="button"
                        @click="switchMode('pages')"
                        class="mt-1 px-4 py-2 rounded-xl text-white text-xs font-bold cursor-pointer"
                        style="background-color: {{ $accent }};">
                    Kembali ke Tampilan PDF
                </button>
            </div>
        </template>

        <template x-if="!textLoading && textLoaded && textPages.some(p => p.text)">
            <div class="max-w-4xl mx-auto space-y-4">
                <template x-for="tp in textPages" :key="tp.number">
                    <template x-if="tp.text">
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                            <div class="px-4 py-2 bg-slate-50 border-b border-slate-100 text-[11px] font-bold text-slate-500 flex items-center justify-between">
                                <span x-text="tp.isCombined ? 'Teks Ekstraksi Dokumen PDF' : ('Halaman ' + tp.number + ' dari ' + totalPages)"></span>
                            </div>
                            <pre class="p-4 sm:p-6 text-xs sm:text-sm text-slate-800 font-sans whitespace-pre-wrap leading-relaxed select-text" x-text="tp.text"></pre>
                        </div>
                    </template>
                </template>
            </div>
        </template>
    </div>

    <!-- Offline / Browser Native Fallback Iframe -->
    <template x-if="!pdfLoading && pdfFallback && currentUrl">
        <iframe :src="currentUrl + '#view=FitH&toolbar=1'"
                class="w-full flex-1 border-0 bg-white block"
                title="Pratinjau PDF Dalam Sistem"></iframe>
    </template>
</div>

