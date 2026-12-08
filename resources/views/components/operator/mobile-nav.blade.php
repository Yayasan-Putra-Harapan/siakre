<!-- Mobile Sticky Top Bar -->
<header class="lg:hidden sticky top-0 z-40 bg-white/95 backdrop-blur-md text-slate-800 shadow-xs border-b border-slate-200">
    <div class="flex items-center justify-between px-4 h-16">
        <a href="{{ route('operator.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 bg-white rounded-lg p-1 border border-slate-200 shadow-xs shrink-0 flex items-center justify-center overflow-hidden">
                <img src="{{ $opLogo }}"
                     alt="Logo {{ $opJenjang->label() }}"
                     class="w-full h-full object-contain rounded-md">
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                    <span class="font-bold text-sm text-slate-900 tracking-tight">SIAKRE</span>
                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold text-white uppercase"
                          style="background-color: {{ $opTheme['primary'] }};">{{ $opJenjang->label() }}</span>
                </div>
                <span class="block text-[10px] text-slate-500 leading-none truncate">{{ $opSchoolName ?? ($opUser->school_name ?: 'Putra Harapan') }}</span>
            </div>
        </a>

        <div class="flex items-center gap-2 shrink-0">
            @include('components.shared.notification-bell', ['accent' => $opTheme['primary'], 'accentDark' => $opTheme['dark']])
            <button type="button"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    aria-label="Toggle Menu"
                    class="p-2 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus:outline-none transition cursor-pointer">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    <path x-show="mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>
</header>

<!-- Mobile Drawer Overlay -->
<div x-show="mobileMenuOpen"
     @click="mobileMenuOpen = false"
     class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 lg:hidden"
     style="display: none;">
</div>

<!-- Mobile Drawer Panel -->
<aside x-show="mobileMenuOpen"
       x-transition:enter="transition ease-out duration-200 transform"
       x-transition:enter-start="-translate-x-full"
       x-transition:enter-end="translate-x-0"
       x-transition:leave="transition ease-in duration-150 transform"
       x-transition:leave-start="translate-x-0"
       x-transition:leave-end="-translate-x-full"
       class="fixed inset-y-0 left-0 w-72 bg-[#0B1528] text-slate-200 z-50 shadow-2xl flex flex-col lg:hidden border-r border-slate-800"
       style="display: none;">

    <div class="h-16 flex items-center justify-between px-5 bg-[#08101E] border-b border-slate-800">
        <div class="flex items-center gap-2.5">
            <img src="{{ $opLogo }}" alt="Logo" class="w-8 h-8 object-contain bg-white rounded-lg p-0.5">
            <span class="font-bold text-white text-sm">Portal {{ $opJenjang->label() }}</span>
        </div>
        <button @click="mobileMenuOpen = false" class="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition cursor-pointer">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="px-5 py-4 bg-slate-800/40 border-b border-slate-800 flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg font-bold flex items-center justify-center text-xs text-white shadow-xs"
             style="background-color: {{ $opTheme['primary'] }};">
            {{ strtoupper(substr($opUser->name ?? 'O', 0, 1)) }}
        </div>
        <div class="min-w-0">
            <p class="text-xs font-semibold text-white truncate">{{ $opUser->name ?? 'Operator' }}</p>
            <p class="text-[11px] text-slate-400 truncate">{{ $opUser->email ?? '' }}</p>
        </div>
    </div>

    <nav class="flex-1 px-4 py-5 space-y-1 overflow-y-auto">
        <a href="{{ route('operator.dashboard') }}" @click="mobileMenuOpen = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('operator.dashboard') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
           @if(request()->routeIs('operator.dashboard')) style="border-left: 2px solid {{ $opTheme['primary'] }};" @endif>
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('operator.drive.index') }}" @click="mobileMenuOpen = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('operator.drive.*') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
           @if(request()->routeIs('operator.drive.*')) style="border-left: 2px solid {{ $opTheme['primary'] }};" @endif>
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
            </svg>
            <span>{{ $opJenjang->driveLabel() }}</span>
        </a>

        <a href="{{ route('operator.predictions.index') }}" @click="mobileMenuOpen = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
           @if(request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions')) style="border-left: 2px solid {{ $opTheme['primary'] }};" @endif>
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <span>{{ $opJenjang->simulationLabel() }}</span>
        </a>

        <a href="{{ route('operator.predictions.history') }}" @click="mobileMenuOpen = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('operator.predictions.history', 'operator.predictions.show') ? 'bg-slate-800 text-white font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
           @if(request()->routeIs('operator.predictions.history', 'operator.predictions.show')) style="border-left: 2px solid {{ $opTheme['primary'] }};" @endif>
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ $opJenjang->historyLabel() }}</span>
        </a>
    </nav>

    <div class="p-4 bg-[#08101E] border-t border-slate-800">
        <form method="POST" action="{{ route('logout') }}"
              data-confirm="Apakah Anda yakin ingin keluar dari sistem SIAKRE?"
              data-confirm-title="Konfirmasi Keluar"
              data-confirm-button="Ya, Keluar"
              data-confirm-variant="warning">
            @csrf
            <button type="submit"
                    class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold shadow-xs transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span>Keluar dari Sistem</span>
            </button>
        </form>
    </div>
</aside>

<!-- Mobile Bottom Navigation Bar (< lg) -->
<nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200">
    <div class="grid grid-cols-4 h-14 px-1">
        <a href="{{ route('operator.dashboard') }}"
           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-medium transition"
           style="color: {{ request()->routeIs('operator.dashboard') ? $opTheme['primary'] : '#64748b' }};">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('operator.drive.index') }}"
           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-medium transition"
           style="color: {{ request()->routeIs('operator.drive.*') ? $opTheme['primary'] : '#64748b' }};">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
            </svg>
            <span>Drive</span>
        </a>

        <a href="{{ route('operator.predictions.index') }}"
           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-medium transition"
           style="color: {{ request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions') ? $opTheme['primary'] : '#64748b' }};">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <span>Prediksi</span>
        </a>

        <a href="{{ route('operator.predictions.history') }}"
           class="flex flex-col items-center justify-center gap-0.5 text-[10px] font-medium transition"
           style="color: {{ request()->routeIs('operator.predictions.history', 'operator.predictions.show') ? $opTheme['primary'] : '#64748b' }};">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Riwayat</span>
        </a>
    </div>
</nav>
