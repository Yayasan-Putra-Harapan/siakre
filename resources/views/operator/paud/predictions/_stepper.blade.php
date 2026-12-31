@php
    $isRepairMode = $prediction->status === 'calculated';
    $firstRank = $firstIncomplete
        ? (($firstIncomplete['order'] - 1) * 2 + ($firstIncomplete['step'] === 'questions' ? 1 : 0))
        : 9999;
    $renderedStepGroups = 0;
@endphp

<!-- Guided Stepper -->
<div class="thunderbird-card p-3.5 sm:p-4">
    <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar text-xs">
        @foreach ($components as $idx => $comp)
            @if ($comp->criteria->isEmpty())
                @continue
            @endif
            @php
                $renderedStepGroups++;
                $orderNum = $idx + 1;
                $compDocsCount = $documentsByComponent->get($comp->id, collect())->count();
                $compQuestionIds = $comp->criteria->flatMap(static fn ($c) => $c->questions->pluck('id'));
                $docsDone = $compDocsCount > 0;
                $questionsDone = $compQuestionIds->isNotEmpty()
                    && $compQuestionIds->every(static fn ($id): bool => in_array($id, $answeredQuestionIds ?? [], true));

                $docRank = ($orderNum - 1) * 2;
                $quesRank = ($orderNum - 1) * 2 + 1;
                $docUnlocked = $isRepairMode || $docRank <= $firstRank;
                $quesUnlocked = $isRepairMode || ($docsDone && $quesRank <= $firstRank);

                $isDocCurrent = ($activePhase === 'documents' && $orderNum === $componentOrder);
                $isQuesCurrent = ($activePhase === 'questions' && $orderNum === $componentOrder);
            @endphp

            @if ($renderedStepGroups > 1)
                <span class="text-slate-300 font-bold shrink-0">&rarr;</span>
            @endif

            @if ($docUnlocked)
                <a href="{{ route('operator.predictions.documents', ['prediction' => $prediction, 'component' => $orderNum]) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap border transition flex items-center gap-1.5 shrink-0 {{ $isDocCurrent ? 'text-white shadow-2xs' : ($docsDone ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50') }}"
                   @if($isDocCurrent) style="background-color: {{ $opTheme['primary'] }}; border-color: {{ $opTheme['primary'] }};" @endif>
                    @if($docsDone && !$isDocCurrent)
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    @endif
                    <span>K{{ $orderNum }}: Dokumen</span>
                    <span class="text-[10px] opacity-80 font-mono">({{ $compDocsCount }})</span>
                </a>
            @else
                <span class="px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap bg-slate-50 text-slate-400 border border-slate-200 shrink-0 cursor-not-allowed flex items-center gap-1">
                    <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>K{{ $orderNum }}: Dokumen</span>
                </span>
            @endif

            @if ($compQuestionIds->isNotEmpty())
                <span class="text-slate-300 text-xs shrink-0">&rsaquo;</span>

                @if ($quesUnlocked)
                    <a href="{{ route('operator.predictions.questions', ['prediction' => $prediction, 'component' => $orderNum]) }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap border transition flex items-center gap-1.5 shrink-0 {{ $isQuesCurrent ? 'text-white shadow-2xs' : ($questionsDone ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50') }}"
                       @if($isQuesCurrent) style="background-color: {{ $opTheme['dark'] }}; border-color: {{ $opTheme['dark'] }};" @endif>
                        @if($questionsDone && !$isQuesCurrent)
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                        @endif
                        <span>K{{ $orderNum }}: Pertanyaan</span>
                    </a>
                @else
                    <span class="px-3 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap bg-slate-50 text-slate-400 border border-slate-200 shrink-0 cursor-not-allowed flex items-center gap-1">
                        <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>K{{ $orderNum }}: Pertanyaan</span>
                    </span>
                @endif
            @endif
        @endforeach
    </div>
</div>
