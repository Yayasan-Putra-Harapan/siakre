@php
    $bodyAccent = $accent ?? '#009FE3';
    $bodyDark = $dark ?? '#0B4274';
@endphp

<!-- Loading Indicator -->
<template x-if="loading">
    <div class="flex flex-col items-center justify-center py-20 px-6 text-center">
        <div class="w-10 h-10 rounded-full border-4 border-slate-200 animate-spin mb-3"
             style="border-top-color: {{ $bodyAccent }};"></div>
        <p class="text-xs font-bold text-slate-600">Memuat pratinjau berkas di dalam sistem...</p>
    </div>
</template>

<!-- Error Banner -->
<template x-if="!loading && errorMsg">
    <div class="flex flex-col items-center justify-center py-16 px-6 text-center space-y-3">
        <p class="text-sm font-bold text-rose-700" x-text="errorMsg"></p>
        <template x-if="downloadUrl">
            <a :href="downloadUrl"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl text-white text-xs font-bold shadow-xs"
               style="background-color: {{ $bodyAccent }};">
                Unduh Berkas
            </a>
        </template>
    </div>
</template>

<!-- Structured Document (.docx) Viewer -->
<template x-if="!loading && !errorMsg && structured && structured.mode === 'document'">
    <div class="max-w-4xl mx-auto my-4 sm:my-6 px-3 sm:px-6 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-8 space-y-3.5">
            <template x-if="!structured.blocks || structured.blocks.length === 0">
                <p class="text-xs text-slate-500 italic text-center py-8">Dokumen tidak memiliki konten teks yang dapat ditampilkan.</p>
            </template>
            <template x-for="(block, idx) in (structured.blocks || [])" :key="idx">
                <div>
                    <template x-if="block.type === 'paragraph'">
                        <p class="text-xs sm:text-sm text-slate-800 leading-relaxed whitespace-pre-line" x-text="block.text"></p>
                    </template>
                    <template x-if="block.type === 'table'">
                        <div class="overflow-x-auto rounded-xl border border-slate-200 my-2">
                            <table class="w-full text-left border-collapse text-xs">
                                <tbody>
                                    <template x-for="(row, rIdx) in block.rows" :key="rIdx">
                                        <tr :class="rIdx === 0 ? 'bg-slate-100 font-bold text-slate-800' : 'border-t border-slate-100 even:bg-slate-50/50 text-slate-700'">
                                            <template x-for="(cell, cIdx) in row" :key="cIdx">
                                                <td class="px-3 py-2 border-r last:border-r-0 border-slate-200 align-top whitespace-pre-line" x-text="cell"></td>
                                            </template>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>
            </template>
            <template x-if="structured.truncated">
                <p class="text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                    Sebagian konten bagian akhir dipotong pada pratinjau cepat. Unduh file untuk melihat keseluruhan dokumen.
                </p>
            </template>
        </div>
    </div>
</template>

<!-- Structured Spreadsheet (.xlsx / .csv) Viewer -->
<template x-if="!loading && !errorMsg && structured && structured.mode === 'table'">
    <div class="max-w-5xl mx-auto my-4 sm:my-6 px-3 sm:px-6 space-y-3">
        <template x-if="structured.sheets && structured.sheets.length > 1">
            <div class="flex flex-wrap gap-1.5">
                <template x-for="(sheet, sIdx) in structured.sheets" :key="sIdx">
                    <button type="button"
                            @click="activeSheet = sIdx"
                            :style="activeSheet === sIdx ? 'background-color: {{ $bodyDark }}; color: #fff;' : ''"
                            :class="activeSheet === sIdx ? '' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer"
                            x-text="sheet.name"></button>
                </template>
            </div>
        </template>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-x-auto">
            <template x-if="structured.sheets && structured.sheets[activeSheet] && structured.sheets[activeSheet].rows.length > 0">
                <table class="w-full text-left border-collapse text-xs">
                    <tbody>
                        <template x-for="(row, rIdx) in structured.sheets[activeSheet].rows" :key="rIdx">
                            <tr :class="rIdx === 0 ? 'bg-slate-100 font-bold text-slate-800' : 'border-t border-slate-100 even:bg-slate-50/50 text-slate-700'">
                                <template x-for="(cell, cIdx) in row" :key="cIdx">
                                    <td class="px-3 py-2 border-r last:border-r-0 border-slate-200 whitespace-nowrap" x-text="cell"></td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </template>
            <template x-if="!structured.sheets || !structured.sheets[activeSheet] || structured.sheets[activeSheet].rows.length === 0">
                <p class="text-xs text-slate-500 italic text-center py-8">Lembar kerja tidak memiliki baris data.</p>
            </template>
        </div>
    </div>
</template>

<!-- Structured Presentation (.pptx) Viewer -->
<template x-if="!loading && !errorMsg && structured && structured.mode === 'slides'">
    <div class="max-w-4xl mx-auto my-4 sm:my-6 px-3 sm:px-6 space-y-4">
        <template x-for="slide in (structured.slides || [])" :key="slide.number">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-2">
                <span class="inline-block px-2.5 py-0.5 rounded-lg text-[10px] font-extrabold text-white"
                      style="background-color: {{ $bodyDark }};"
                      x-text="'Slide ' + slide.number"></span>
                <div class="space-y-1.5 pt-1">
                    <template x-for="(line, lIdx) in slide.lines" :key="lIdx">
                        <p class="text-xs sm:text-sm text-slate-800 leading-relaxed"
                           :class="lIdx === 0 ? 'font-extrabold text-slate-900' : ''"
                           x-text="line"></p>
                    </template>
                    <template x-if="!slide.lines || slide.lines.length === 0">
                        <p class="text-xs text-slate-400 italic">(Slide hanya berisi gambar atau elemen grafis)</p>
                    </template>
                </div>
            </div>
        </template>
    </div>
</template>

<!-- Plain Text (.txt / .log / .json / .md) Viewer -->
<template x-if="!loading && !errorMsg && structured && structured.mode === 'text'">
    <div class="max-w-4xl mx-auto my-4 sm:my-6 px-3 sm:px-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-6">
            <pre class="text-xs sm:text-sm text-slate-800 whitespace-pre-wrap font-mono leading-relaxed" x-text="structured.text || '(File kosong)'"></pre>
        </div>
    </div>
</template>

<!-- Unsupported Binary Fallback -->
<template x-if="!loading && !errorMsg && structured && structured.mode === 'unsupported'">
    <div class="flex flex-col items-center justify-center py-16 px-6 text-center space-y-3">
        <div class="w-14 h-14 rounded-2xl bg-white border border-slate-200 shadow-xs flex items-center justify-center"
             style="color: {{ $bodyDark }};">
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
            </svg>
        </div>
        <h4 class="text-sm font-bold text-slate-800">Pratinjau Langsung Tidak Tersedia</h4>
        <p class="text-xs text-slate-500 max-w-md leading-relaxed" x-text="structured.message"></p>
        <template x-if="downloadUrl">
            <a :href="downloadUrl"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl text-white text-xs font-bold shadow-xs transition"
               style="background-color: {{ $bodyAccent }};">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Unduh Berkas</span>
            </a>
        </template>
    </div>
</template>

