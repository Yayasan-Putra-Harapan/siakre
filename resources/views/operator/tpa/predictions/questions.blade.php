@extends('layouts.operator')

@section('title', 'Pertanyaan Bagian ' . $componentOrder . ' - ' . $prediction->title)
@section('page_title', 'Pertanyaan Bagian ' . $componentOrder)

@php
    $opUnit = $operator->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opTheme = $opJenjang->themeColors();
    $isRepairMode = $prediction->status === 'calculated';

    $initialAnsweredMap = [];
    foreach ($activeComponent->criteria as $crit) {
        foreach ($crit->questions as $q) {
            $savedVal = old("answers.{$q->id}", $answersByQuestion[$q->id] ?? null);
            $initialAnsweredMap[$q->id] = $savedVal !== null && $savedVal !== '';
        }
    }
    $totalQuestionsInComp = count($initialAnsweredMap);
@endphp

@section('content')
<div class="space-y-6"
     x-data="{
        answeredMap: @js($initialAnsweredMap),
        totalQuestions: {{ $totalQuestionsInComp }},
        markAnswered(qId) {
            this.answeredMap[qId] = true;
        },
        get answeredCount() {
            return Object.values(this.answeredMap).filter(Boolean).length;
        },
        get progressPct() {
            return this.totalQuestions > 0 ? Math.round((this.answeredCount / this.totalQuestions) * 100) : 0;
        }
     }">

    <x-operator.page-header
        :title="$activeComponent->name"
        subtitle="Pilih nilai 1 sampai 4 pada setiap pertanyaan sesuai dokumen bukti."
        :backUrl="route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $componentOrder])"
        :backLabel="'Kembali ke Upload Dokumen Bagian ' . $componentOrder"
        :badge="'Bagian ' . $componentOrder . ' • ' . $totalQuestionsInComp . ' Soal'" />

    @includeFirst(["operator.{$opJenjang->value}.predictions._stepper", 'operator.predictions._stepper'], ['activePhase' => 'questions'])

    <!-- Progress Bar + Reference Files -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-4 rounded-2xl p-5 text-white flex flex-col justify-between space-y-3 shadow-sm"
             style="background: {{ $opTheme['hero_gradient'] ?? $opTheme['dark'] }};">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-white/85">Progres Pengisian</span>
                <span class="text-sm font-extrabold" x-text="progressPct + '%'"></span>
            </div>
            <div class="text-3xl font-extrabold leading-none">
                <span x-text="answeredCount"></span> / {{ $totalQuestionsInComp }}
                <span class="text-xs font-medium text-white/85 ml-1">Soal</span>
            </div>
            <div class="w-full h-2 rounded-full bg-white/25 overflow-hidden">
                <div class="h-full rounded-full bg-white transition-all duration-300" :style="'width: ' + progressPct + '%'"></div>
            </div>
        </div>

        <div class="lg:col-span-8 thunderbird-card p-5 space-y-3 flex flex-col justify-between">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">
                    Dokumen Bagian {{ $componentOrder }} ({{ $componentDocuments->count() }} File)
                </h3>
                <a href="{{ route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $componentOrder]) }}"
                   class="text-xs font-bold hover:underline shrink-0" style="color: {{ $opTheme['mid'] }};">
                    + Ubah Dokumen
                </a>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($componentDocuments as $cDoc)
                    <button type="button"
                            @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                'url' => route('operator.predictions.document-preview', ['prediction' => $prediction, 'document' => $cDoc]),
                                'name' => $cDoc->file_name,
                                'extension' => strtolower($cDoc->file_extension ?? pathinfo($cDoc->file_name, PATHINFO_EXTENSION)),
                            ]) }})"
                            class="op-hover-tile inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 text-slate-800 border border-slate-200 text-xs font-semibold transition cursor-pointer">
                        <span class="truncate max-w-[200px]">{{ $cDoc->document_title ?: $cDoc->file_name }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Questions Form -->
    <form method="POST" action="{{ route('operator.predictions.questions.save', $prediction) }}" class="space-y-5">
        @csrf
        <input type="hidden" name="component_order" value="{{ $componentOrder }}">

        @php
            $deduplicatedEvidenceNotes = $activeComponent->deduplicatedEvidenceByCriterion($components ?? null);
        @endphp
        @foreach ($activeComponent->criteria as $crit)
            @php
                $uniqueCritEvidence = $deduplicatedEvidenceNotes[$crit->id] ?? '';
            @endphp
            <div class="thunderbird-card p-5 sm:p-6 space-y-4">
                <div class="pb-3 border-b border-slate-100 space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold text-white"
                              style="background-color: {{ $opTheme['dark'] }};">
                            {{ $crit->code ?: ('C'.$loop->iteration) }}
                        </span>
                    </div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 leading-snug">{{ $crit->title }}</h3>
                    @if ($uniqueCritEvidence !== '')
                        <p class="text-xs text-slate-500">
                            <strong>Acuan Bukti:</strong> {{ $uniqueCritEvidence }}
                        </p>
                    @endif
                </div>

                <div class="space-y-4">
                    @foreach ($crit->questions as $q)
                        @php
                            $savedRating = old("answers.{$q->id}", $answersByQuestion[$q->id] ?? null);
                            $scalePalette = $opTheme['scale_colors'] ?? [];
                            $scales = [
                                1 => ['label' => $q->scale_1_label ?: 'Kurang', 'activeBg' => $scalePalette[1] ?? $opTheme['deep']],
                                2 => ['label' => $q->scale_2_label ?: 'Cukup Baik', 'activeBg' => $scalePalette[2] ?? $opTheme['dark']],
                                3 => ['label' => $q->scale_3_label ?: 'Baik', 'activeBg' => $scalePalette[3] ?? $opTheme['mid']],
                                4 => ['label' => $q->scale_4_label ?: 'Sangat Baik', 'activeBg' => $scalePalette[4] ?? $opTheme['primary']],
                            ];
                        @endphp

                        <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-3">
                            <p class="text-xs sm:text-sm font-semibold text-slate-900 leading-relaxed">
                                <span class="font-bold mr-1" style="color: {{ $opTheme['primary'] }};">{{ $loop->iteration }}.</span>
                                {{ $q->question_text }}
                            </p>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                @foreach ($scales as $val => $scaleMeta)
                                    <label class="op-hover-border relative flex flex-col items-center justify-center rounded-xl border cursor-pointer transition text-center bg-white border-slate-200 overflow-hidden has-[:checked]:border-transparent has-[:checked]:shadow-sm">
                                        <input type="radio"
                                               name="answers[{{ $q->id }}]"
                                               value="{{ $val }}"
                                               required
                                               @change="markAnswered({{ $q->id }})"
                                               @checked((int) $savedRating === $val)
                                               class="sr-only peer">
                                        <span class="peer-checked:hidden w-full py-2.5 px-2 flex flex-col items-center justify-center">
                                            <span class="text-lg font-extrabold text-slate-900 leading-none">{{ $val }}</span>
                                            <span class="text-[11px] font-semibold text-slate-500 mt-1">{{ $scaleMeta['label'] }}</span>
                                        </span>
                                        <span class="hidden peer-checked:flex flex-col items-center justify-center w-full py-2.5 px-2 text-white"
                                              style="background-color: {{ $scaleMeta['activeBg'] }};">
                                            <span class="text-lg font-extrabold leading-none">{{ $val }}</span>
                                            <span class="text-[11px] font-bold mt-1">{{ $scaleMeta['label'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            @error("answers.{$q->id}")
                                <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <!-- Submit Footer -->
        <div class="thunderbird-card p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sticky bottom-4 z-20 bg-white/95 backdrop-blur-md shadow-lg">
            <p class="text-xs font-bold text-slate-800">
                Bagian {{ $componentOrder }} dari {{ $totalComponents }} &bull;
                <span x-text="answeredCount + '/' + totalQuestions + ' Soal Terjawab'"></span>
            </p>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if ($isRepairMode)
                    <button type="submit"
                            name="after_action"
                            value="calculate"
                            class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm transition cursor-pointer">
                        Simpan &amp; Hitung Ulang
                    </button>
                @endif

                @php
                    $resolvedNextOrder = $nextComponentOrder ?? null;
                @endphp
                <button type="submit"
                        name="after_action"
                        value="next"
                        class="px-5 py-2.5 rounded-xl text-white font-bold text-xs sm:text-sm shadow-sm transition cursor-pointer hover:opacity-95"
                        style="background-color: {{ $resolvedNextOrder !== null ? $opTheme['primary'] : $opTheme['dark'] }};">
                    {{ $resolvedNextOrder !== null ? 'Lanjut Bagian ' . $resolvedNextOrder . ' →' : 'Simpan & Lihat Hasil Nilai →' }}
                </button>
            </div>
        </div>
    </form>

</div>
@endsection
