@extends('layouts.admin')

@section('title', 'Detail Pantauan Dokumen - ' . $document->document_title)
@section('page_title', 'Detail Monitoring Dokumen')

@section('content')
    <div class="space-y-6">
        <!-- Page Header (Editorial Leopold's Style) -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-2 border-b border-[#DCE5F6]">
            <div class="space-y-1">
                <a href="{{ route('admin.monitoring.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2563EB] hover:underline mb-1">
                    <span>&larr;</span>
                    <span>Kembali ke Daftar Monitoring Dokumen</span>
                </a>
                <div class="flex items-center gap-2">
                    <h1 class="font-extrabold tracking-tight text-2xl sm:text-3xl font-bold text-[#051847] tracking-tight">
                        {{ $document->document_title }}
                    </h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $document->jenjang->badgeClasses() }}">
                        Jenjang {{ $document->jenjang->label() }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button"
                        @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                            'url' => route('admin.monitoring.preview', $document),
                            'downloadUrl' => route('admin.monitoring.download', $document),
                            'name' => $document->file_name,
                            'extension' => strtolower($document->file_extension),
                        ]) }})"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-[#C9DCFE] bg-white hover:bg-[#F5F8FE] text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <span>Perbesar Pratinjau</span>
                </button>
                <a href="{{ route('admin.monitoring.download', $document) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white text-xs font-semibold shadow-2xs transition">
                    <svg class="w-4 h-4 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Unduh Berkas</span>
                </a>
            </div>
        </div>

        <!-- Status Strip -->
        <div class="flex flex-wrap items-center gap-2.5 -mt-2">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold border {{ $document->status->badgeClasses() }}">
                {{ $document->status->label() }}
            </span>
            <span class="text-xs text-slate-500 font-medium">
                Tahun Ajaran {{ $document->academic_year }} &bull; Diunggah {{ $document->created_at->translatedFormat('d M Y, H:i') }}
            </span>
        </div>

        <!-- Main Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left Column: Info & Review Form -->
            <div class="lg:col-span-5 space-y-6">

                <!-- Metadata Card -->
                <div class="modern-card p-5 sm:p-6 space-y-4">
                    <h3 class="font-extrabold tracking-tight text-lg font-bold text-[#051847] pb-2.5 border-b border-[#DCE5F6]">
                        Informasi Berkas Prediksi
                    </h3>

                    <div class="space-y-3.5 text-xs">
                        <div>
                            <span class="text-slate-400 block mb-0.5 font-medium">Satuan Pendidikan / Unit Sekolah</span>
                            <p class="font-bold text-slate-900 text-sm">{{ $document->schoolUnit?->name ?? $document->operator->school_name }}</p>
                            <p class="text-slate-500 mt-0.5">Diunggah oleh: {{ $document->operator->name }} ({{ $document->operator->email }})</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-2 border-t border-[#EDF2FC]">
                            <div>
                                <span class="text-slate-400 block mb-0.5 font-medium">Komponen Standar</span>
                                <p class="font-semibold text-slate-800">{{ $document->standard_component }}</p>
                            </div>
                            <div>
                                <span class="text-slate-400 block mb-0.5 font-medium">Kode Indikator</span>
                                <p class="font-mono font-bold text-[#2563EB] text-sm">{{ $document->indicator_code ?: '-' }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-2 border-t border-[#EDF2FC]">
                            <div>
                                <span class="text-slate-400 block mb-0.5 font-medium">Skor Estimasi Mandiri</span>
                                <p class="font-extrabold tracking-tight text-2xl font-bold text-[#051847]">
                                    {{ $document->self_score ? number_format($document->self_score, 1) : '-' }}
                                </p>
                            </div>
                            <div>
                                <span class="text-slate-400 block mb-0.5 font-medium">Format &amp; Ukuran</span>
                                <p class="font-semibold text-slate-700">
                                    {{ strtoupper($document->file_extension) }} ({{ $document->formatted_file_size }})
                                </p>
                            </div>
                        </div>

                        @if ($document->regulation)
                            <div class="pt-2 border-t border-[#EDF2FC]">
                                <span class="text-slate-400 block mb-1 font-medium">Pedoman Acuan</span>
                                @if ($document->regulation->input_mode === 'upload' && $document->regulation->file_path)
                                    <button type="button"
                                            @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                                'url' => route('admin.regulations.preview', $document->regulation),
                                                'downloadUrl' => route('admin.regulations.download', $document->regulation),
                                                'name' => $document->regulation->file_name ?? $document->regulation->title,
                                                'extension' => strtolower($document->regulation->file_extension ?? pathinfo((string) $document->regulation->file_name, PATHINFO_EXTENSION)),
                                            ]) }})"
                                            class="w-full p-2.5 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6] font-semibold text-slate-800 hover:text-[#2563EB] flex items-center justify-between gap-2 transition text-left cursor-pointer">
                                        <span class="truncate">{{ $document->regulation->title }}</span>
                                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                @else
                                    <a href="{{ route('admin.regulations.review', $document->regulation) }}"
                                       class="p-2.5 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6] font-semibold text-slate-800 hover:text-[#2563EB] flex items-center justify-between gap-2 transition">
                                        <span class="truncate">{{ $document->regulation->title }}</span>
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded bg-white border border-[#DCE5F6] shrink-0">Lihat Aturan</span>
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if ($document->description)
                            <div class="pt-2 border-t border-[#EDF2FC]">
                                <span class="text-slate-400 block mb-1 font-medium">Keterangan Operator</span>
                                <div class="p-3 bg-[#F5F8FE] rounded-xl text-slate-700 leading-relaxed border border-[#DCE5F6]">
                                    {{ $document->description }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                @if ($criterionAnswers->isNotEmpty())
                    <div class="modern-card p-5 space-y-3">
                        <h3 class="font-extrabold tracking-tight text-lg font-bold text-[#051847] pb-2.5 border-b border-[#DCE5F6]">
                            Jawaban Kuesioner Operator ({{ $document->regulation_criterion_id ? 'Kriteria '.$document->indicator_code : ($document->component?->code ?? $document->standard_component) }})
                        </h3>
                        <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                            @foreach ($criterionAnswers as $ans)
                                <div class="p-3 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6] flex items-start justify-between gap-3 text-xs">
                                    <div class="space-y-0.5 min-w-0">
                                        @if (! $document->regulation_criterion_id && $ans->criterion)
                                            <span class="inline-block px-1.5 py-0.2 rounded bg-white text-slate-700 border border-[#DCE5F6] font-mono text-[10px] font-bold">
                                                {{ $ans->criterion->code ?: ('Kriteria '.$ans->criterion->sort_order) }}
                                            </span>
                                        @endif
                                        <p class="text-slate-700 leading-relaxed">{{ $ans->question?->question_text }}</p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-lg font-bold shrink-0 text-xs {{ $ans->rating >= 3 ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                                        Skor {{ $ans->rating }}/4
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Admin Review Form Card -->
                <div class="modern-card p-5 sm:p-6"
                     x-data="{ selectedStatus: '{{ old('status', $document->status->value) }}' }">
                    <h3 class="font-extrabold tracking-tight text-lg font-bold text-[#051847] pb-2.5 border-b border-[#DCE5F6] mb-4">
                        Hasil Pemantauan Admin
                    </h3>

                    <form method="POST" action="{{ route('admin.monitoring.update-status', $document) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-xs sm:text-sm font-semibold text-slate-700 mb-2">
                                Status Validitas Dokumen <span class="text-rose-500">*</span>
                            </label>
                            <div class="space-y-2">
                                @foreach ($statusOptions as $status)
                                    <label class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition hover:bg-[#F5F8FE] has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#EEF4FF]/50 border-[#DCE5F6]">
                                        <input type="radio"
                                               name="status"
                                               x-model="selectedStatus"
                                               value="{{ $status->value }}"
                                               class="w-4 h-4 text-[#2563EB] focus:ring-[#2563EB]"
                                               @checked(old('status', $document->status->value) === $status->value)>
                                        <span class="text-xs sm:text-sm font-semibold text-slate-800">{{ $status->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('status')
                                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="admin_notes" class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1.5">
                                Catatan Verifikasi / Feedback untuk Operator
                                <span x-show="selectedStatus === 'revisi'" class="text-rose-600 font-semibold">(Wajib diisi untuk Revisi *)</span>
                            </label>
                            <textarea name="admin_notes"
                                      id="admin_notes"
                                      rows="4"
                                      :required="selectedStatus === 'revisi'"
                                      placeholder="Tuliskan catatan persetujuan atau poin dokumen mana yang wajib direvisi oleh operator..."
                                      class="w-full p-3.5 rounded-xl border border-[#C9DCFE] bg-white text-sm leading-relaxed text-slate-900 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10 transition">{{ old('admin_notes', $document->admin_notes) }}</textarea>
                            @error('admin_notes')
                                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($document->reviewed_by)
                            <div class="p-3 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6] text-xs text-slate-600">
                                Terakhir dipantau oleh <strong class="text-slate-800">{{ $document->reviewer->name ?? 'Admin' }}</strong>
                                pada {{ $document->reviewed_at?->translatedFormat('d M Y, H:i') }}.
                            </div>
                        @endif

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white font-bold text-xs sm:text-sm shadow-2xs transition cursor-pointer">
                            Simpan Status Pantauan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Column: Document Viewer -->
            <div class="lg:col-span-7">
                <div class="modern-card overflow-hidden flex flex-col h-[520px] sm:h-[650px] lg:h-[780px]">
                    <div class="px-5 py-3 bg-[#F5F8FE] border-b border-[#DCE5F6] flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span class="text-xs font-semibold text-slate-800 truncate">
                                Pratinjau: {{ $document->file_name }}
                            </span>
                        </div>

                        <button type="button"
                                @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                    'url' => route('admin.monitoring.preview', $document),
                                    'downloadUrl' => route('admin.monitoring.download', $document),
                                    'name' => $document->file_name,
                                    'extension' => strtolower($document->file_extension),
                                ]) }})"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-[#2563EB] hover:underline shrink-0 cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                            </svg>
                            <span>Layar Penuh</span>
                        </button>
                    </div>

                    <div class="flex-1 bg-[#F5F8FE]/80 relative overflow-auto">
                        @php
                            $docExt = strtolower((string) $document->file_extension);
                            $isInlineStructured = in_array($docExt, ['txt', 'csv', 'md', 'log', 'json', 'docx', 'xlsx', 'pptx']);
                        @endphp
                        @if ($docExt === 'pdf')
                            <x-shared.pdf-viewer
                                :url-expr="\Illuminate\Support\Js::from(route('admin.monitoring.preview', $document))"
                                active-expr="true"
                                :download-url-expr="\Illuminate\Support\Js::from(route('admin.monitoring.download', $document))"
                                accent="#2563EB"
                                accent-dark="#051847"
                                height-class="h-full" />
                        @elseif (in_array($docExt, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp', 'svg']))
                            <div class="w-full h-full flex items-center justify-center p-4 overflow-auto">
                                <img src="{{ route('admin.monitoring.preview', $document) }}"
                                     alt="{{ $document->document_title }}"
                                     class="max-w-full max-h-full object-contain rounded-lg shadow-sm">
                            </div>
                        @elseif ($isInlineStructured)
                            <div class="w-full h-full overflow-auto"
                                 x-data="{
                                     loading: true,
                                     errorMsg: '',
                                     structured: null,
                                     activeSheet: 0,
                                     downloadUrl: {{ \Illuminate\Support\Js::from(route('admin.monitoring.download', $document)) }},
                                     init() {
                                         fetch({{ \Illuminate\Support\Js::from(route('admin.monitoring.preview', $document) . '?structured=1') }}, {
                                             headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                             credentials: 'same-origin'
                                         })
                                         .then(r => { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
                                         .then(d => { this.structured = d; })
                                         .catch(() => { this.errorMsg = 'Gagal memuat pratinjau isi dokumen di dalam sistem.'; })
                                         .finally(() => { this.loading = false; });
                                     }
                                 }">
                                @include('components.shared.structured-preview-body', ['accent' => '#2563EB', 'dark' => '#051847'])
                            </div>
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center p-8 text-center">
                                <div class="w-12 h-12 rounded-xl bg-white shadow-xs border border-[#DCE5F6] flex items-center justify-center text-slate-500 mb-3">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <h4 class="text-sm font-semibold text-slate-800">Pratinjau Inline Tidak Tersedia</h4>
                                <p class="text-xs text-slate-500 max-w-sm mt-1 mb-4">
                                    File bertipe {{ strtoupper($document->file_extension) }} tidak dapat dipratinjau langsung di browser. Silakan unduh dokumen untuk melihatnya.
                                </p>
                                <a href="{{ route('admin.monitoring.download', $document) }}"
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white text-xs font-semibold shadow-2xs">
                                    Unduh File Dokumen
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
