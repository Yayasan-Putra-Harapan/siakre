@extends('layouts.operator')

@section('title', 'Simulasi Nilai Akreditasi')
@section('page_title', 'Simulasi Nilai')

@php
    $opUnit = $operator->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opTheme = $opJenjang->themeColors();
@endphp

@section('content')
<div class="space-y-6">

    <x-operator.page-header
        title="Mulai Simulasi Nilai Akreditasi"
        subtitle="Isi nama sesi di bawah, lalu unggah dokumen dan jawab pertanyaan pada tiap bagian secara berurutan."
        badge="Jenjang {{ $opJenjang->regulationScope()->label() }}" />

    @if (! $activeRegulation)
        <div class="thunderbird-card p-10 text-center space-y-2">
            <h2 class="text-lg font-bold text-slate-900">Pedoman Belum Tersedia</h2>
            <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                Admin belum mengaktifkan pedoman penilaian untuk jenjang {{ $opJenjang->regulationScope()->label() }}.
            </p>
        </div>
    @else
        <!-- Start New Simulation Card -->
        <section class="thunderbird-card p-6 sm:p-7 space-y-5">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border"
                      style="background-color: {{ $opTheme['light'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }}; border-color: {{ $opTheme['soft_border'] }};">
                    Pedoman Aktif &bull; Tahun {{ $activeRegulation->year }}
                </span>
                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">
                    {{ $activeRegulation->title }}
                </h2>
                @if ($activeRegulation->regulation_number)
                    <p class="text-xs text-slate-500">{{ $activeRegulation->regulation_number }}</p>
                @endif
            </div>

            <form method="POST" action="{{ route('operator.predictions.start') }}" class="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-12 gap-3.5 items-end">
                @csrf
                <div class="sm:col-span-6">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Simulasi (Opsional)</label>
                    <input type="text" name="title" placeholder="Contoh: Simulasi Persiapan Akreditasi {{ $opJenjang->label() }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm bg-slate-50 focus:bg-white focus:outline-none transition">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tahun Ajaran</label>
                    <input type="text" name="academic_year" value="{{ $defaultAcademicYear ?? '2025/2026' }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm bg-slate-50 focus:bg-white focus:outline-none transition">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl text-white font-bold text-xs sm:text-sm shadow-sm transition hover:opacity-95 cursor-pointer"
                            style="background-color: {{ $opTheme['primary'] }};">
                        Mulai Simulasi &rarr;
                    </button>
                </div>
            </form>
        </section>

        <!-- Component Overview -->
        <section class="space-y-3">
            <h3 class="text-sm font-bold text-slate-800">
                Bagian yang Harus Diisi ({{ $activeRegulation->components->count() }} Komponen)
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                @foreach ($activeRegulation->components->sortBy('sort_order')->values() as $idx => $comp)
                    <div class="thunderbird-card p-4 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full"
                                  style="background-color: {{ $opTheme['light'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};">
                                Bagian {{ $idx + 1 }}
                            </span>
                            <span class="text-[11px] text-slate-400">
                                {{ $comp->criteria->isNotEmpty() ? $comp->criteria->count() . ' Kriteria' : 'Tanpa Kriteria' }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm font-bold text-slate-900 line-clamp-2">{{ $comp->name }}</p>
                        @if ($comp->criteria->isEmpty())
                            <p class="text-[11px] text-slate-500 italic">{{ $comp->resolvedEmptyCriteriaNote() }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Existing Unfinished Drafts -->
    @if ($draftPredictions->isNotEmpty())
        <div class="thunderbird-card p-5 space-y-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">
                Draft Belum Selesai ({{ $draftPredictions->count() }})
            </h3>
            <div class="space-y-3">
                @foreach ($draftPredictions as $draft)
                    @php
                        $isDraftOutdated = $draft->isOutdatedDraft($activeRegulation ?? null, true);
                    @endphp
                    @if ($isDraftOutdated)
                        <div class="p-4 rounded-2xl border border-rose-200 bg-rose-50/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-600 text-white">
                                        Pedoman Lama &bull; Wajib Diganti
                                    </span>
                                    <p class="text-sm font-extrabold text-rose-950">{{ $draft->title }}</p>
                                </div>
                                <p class="text-xs text-rose-800 leading-relaxed">
                                    Draft ini masih memakai pedoman lama (<strong>{{ $draft->regulation_title_snapshot ?: 'Pedoman Sebelumnya' }}</strong>) dan belum dikirim ke Admin sehingga tidak dapat dilanjutkan.
                                    @if ($activeRegulation)
                                        Silakan hapus draft ini dan mulai simulasi menggunakan pedoman terbaru (<strong>{{ $activeRegulation->title }}</strong>).
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <form method="POST"
                                      action="{{ route('operator.predictions.destroy', $draft) }}"
                                      data-confirm="Draft &quot;{{ $draft->title }}&quot; masih menggunakan pedoman lama ({{ $draft->regulation_title_snapshot ?: 'Pedoman Lama' }}) dan belum sempat dikirim ke Admin. Hapus draft lama ini sekarang untuk mengganti ke simulasi pedoman terbaru?"
                                      data-confirm-title="Ganti ke Pedoman Baru &amp; Hapus Draft Lama"
                                      data-confirm-button="Ya, Hapus &amp; Ganti Pedoman Baru"
                                      data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="from_view" value="replace_outdated">
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer shadow-2xs">
                                        Hapus &amp; Ganti Pedoman Baru &rarr;
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl border border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-slate-900">{{ $draft->title }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Tahap: <strong>{{ $draft->current_step === 'questions' ? 'Isi Pertanyaan' : 'Upload Dokumen' }} Komponen {{ $draft->current_component_order }}</strong>
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <form method="POST"
                                      action="{{ route('operator.predictions.destroy', $draft) }}"
                                      data-confirm="Hapus draft simulasi &quot;{{ $draft->title }}&quot;? Berkas yang terpasang pada draft ini akan ikut dihapus."
                                      data-confirm-title="Hapus Draft Simulasi"
                                      data-confirm-button="Ya, Hapus"
                                      data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="from_view" value="index">
                                    <button type="submit"
                                            class="px-3.5 py-2 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 text-xs font-bold transition cursor-pointer">
                                        Hapus
                                    </button>
                                </form>

                                <a href="{{ $draft->current_step === 'questions'
                                        ? route('operator.predictions.questions', ['prediction' => $draft, 'component' => $draft->current_component_order])
                                        : route('operator.predictions.documents', ['prediction' => $draft, 'component' => $draft->current_component_order]) }}"
                                   class="px-4 py-2 rounded-xl text-white text-xs font-bold transition shrink-0"
                                   style="background-color: {{ $opTheme['primary'] }};">
                                    Lanjutkan &rarr;
                                </a>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    @if ($completedPredictions->isNotEmpty())
        <div class="thunderbird-card p-4 sm:px-5 flex flex-wrap items-center justify-between gap-3"
             style="background-color: {{ $opTheme['light'] }}; border-color: {{ $opTheme['soft_border'] }};">
            <p class="text-xs sm:text-sm font-semibold" style="color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};">
                Anda sudah memiliki {{ $completedPredictions->count() }} riwayat simulasi sebelumnya.
            </p>
            <a href="{{ route('operator.predictions.history') }}" class="text-xs font-bold hover:underline shrink-0" style="color: {{ $opTheme['dark'] }};">
                Buka Riwayat &rarr;
            </a>
        </div>
    @endif

</div>
@endsection
