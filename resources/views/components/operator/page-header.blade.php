@props([
    'title',
    'subtitle' => null,
    'backUrl' => null,
    'backLabel' => 'Kembali',
    'badge' => null,
    'eyebrow' => null,
])

<div class="thunderbird-card px-5 sm:px-7 py-5 sm:py-6">
    @if ($backUrl)
        <a href="{{ $backUrl }}"
           class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900 mb-2.5 transition group">
            <svg class="w-3.5 h-3.5 transition-transform group-hover:-translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            <span>{{ $backLabel }}</span>
        </a>
    @endif

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="min-w-0 flex-1 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                    {{ $title }}
                </h1>
                @if ($badge)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border"
                          style="background-color: var(--op-light, #FFF0F0); color: var(--op-deep, #900C0C); border-color: var(--op-border, #FFC1C1);">
                        {{ $badge }}
                    </span>
                @endif
            </div>

            @if ($subtitle)
                <p class="text-xs sm:text-sm text-slate-500 max-w-2xl leading-relaxed">
                    {{ $subtitle }}
                </p>
            @endif
        </div>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
