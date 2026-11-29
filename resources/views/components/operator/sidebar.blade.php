<aside
    class="hidden lg:flex lg:flex-col lg:fixed lg:inset-y-0 z-30 bg-[#0B1528] text-slate-300 border-r border-slate-800 transition-all duration-300 ease-out select-none"
    :class="sidebarCollapsed ? 'lg:w-20' : 'lg:w-72'">

    <!-- Top Brand & Collapse Toggle -->
    <div class="h-16 flex items-center justify-between px-4 border-b border-slate-800/80 bg-[#08101E]">
        <a href="{{ route('operator.dashboard') }}" class="flex items-center gap-3 min-w-0 overflow-hidden">
            <div class="w-10 h-10 rounded-xl bg-white p-1 shadow-xs border border-slate-700 shrink-0 flex items-center justify-center overflow-hidden">
                <img src="{{ $opLogo }}"
                     alt="Logo {{ $opJenjang->label() }}"
                     class="w-full h-full object-contain rounded-lg">
            </div>
            <div class="min-w-0 transition-opacity duration-200" x-show="!sidebarCollapsed" x-transition.opacity>
                <div class="flex items-center gap-2">
                    <span class="text-base font-bold tracking-tight text-white">SIAKRE</span>
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold text-white uppercase tracking-wider"
                          style="background-color: {{ $opTheme['primary'] }};">
                        {{ $opJenjang->label() }}
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 font-medium truncate">{{ $opSchoolName ?? ($opUser->school_name ?: 'Putra Harapan') }}</p>
            </div>
        </a>

        <button type="button"
                @click="toggleSidebar()"
                title="Perkecil / Perlebar Menu"
                class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition shrink-0 cursor-pointer">
            <svg class="w-4 h-4 transition-transform duration-300"
                 :class="sidebarCollapsed ? 'rotate-180' : ''"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
            </svg>
        </button>
    </div>

    <!-- Navigation Links -->
    <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto no-scrollbar">
        <div class="px-3 pb-2 text-[10px] font-bold tracking-widest text-slate-500 uppercase" x-show="!sidebarCollapsed">
            Portal Sekolah
        </div>

        <!-- Dashboard -->
        <a href="{{ route('operator.dashboard') }}"
           title="Dashboard Operator"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('operator.dashboard') ? 'bg-slate-800 text-white font-semibold shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
           @if(request()->routeIs('operator.dashboard')) style="border-left: 2px solid {{ $opTheme['primary'] }};" @endif>
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('operator.dashboard') ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span class="truncate" x-show="!sidebarCollapsed">Dashboard</span>
        </a>

        <!-- Drive Arsip Internal -->
        <a href="{{ route('operator.drive.index') }}"
           title="Drive Arsip Internal"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('operator.drive.*') ? 'bg-slate-800 text-white font-semibold shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
           @if(request()->routeIs('operator.drive.*')) style="border-left: 2px solid {{ $opTheme['primary'] }};" @endif>
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('operator.drive.*') ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
            </svg>
            <div class="flex-1 flex items-center justify-between min-w-0 gap-2" x-show="!sidebarCollapsed">
                <span class="truncate">Drive Arsip Saya</span>
                <span class="px-1.5 py-0.2 rounded text-[10px] font-semibold bg-slate-700 text-slate-300 shrink-0">
                    Privat
                </span>
            </div>
        </a>

        <div class="pt-5 px-3 pb-2 text-[10px] font-bold tracking-widest text-slate-500 uppercase" x-show="!sidebarCollapsed">
            Akreditasi BAN-PDM
        </div>

        <!-- Prediksi Akreditasi SAW -->
        <a href="{{ route('operator.predictions.index') }}"
           title="Prediksi Akreditasi SAW"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions') ? 'bg-slate-800 text-white font-semibold shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
           @if(request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions')) style="border-left: 2px solid {{ $opTheme['primary'] }};" @endif>
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions') ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <span class="truncate" x-show="!sidebarCollapsed">Hitung Prediksi SAW</span>
        </a>

        <!-- Riwayat Prediksi -->
        <a href="{{ route('operator.predictions.history') }}"
           title="Riwayat Prediksi & Perbaikan"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('operator.predictions.history', 'operator.predictions.show') ? 'bg-slate-800 text-white font-semibold shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
           @if(request()->routeIs('operator.predictions.history', 'operator.predictions.show')) style="border-left: 2px solid {{ $opTheme['primary'] }};" @endif>
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('operator.predictions.history', 'operator.predictions.show') ? 'text-white' : 'text-slate-400 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="truncate" x-show="!sidebarCollapsed">Riwayat Prediksi</span>
        </a>
    </nav>

    <!-- Bottom Profile & Logout -->
    <div class="p-3 border-t border-slate-800/80 bg-[#08101E]">
        <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-800/50 border border-slate-700/50">
            <div class="w-8 h-8 rounded-lg font-bold flex items-center justify-center text-xs text-white shrink-0"
                 style="background-color: {{ $opTheme['primary'] }};">
                {{ strtoupper(substr($opUser->name ?? 'O', 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1" x-show="!sidebarCollapsed">
                <p class="text-xs font-semibold text-white truncate">{{ $opUser->name ?? 'Operator' }}</p>
                <p class="text-[11px] text-slate-400 truncate">{{ $opUser->email ?? '' }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}" x-show="!sidebarCollapsed" class="shrink-0"
                  data-confirm="Apakah Anda yakin ingin keluar dari sistem SIAKRE?"
                  data-confirm-title="Konfirmasi Keluar"
                  data-confirm-button="Ya, Keluar"
                  data-confirm-variant="warning">
                @csrf
                <button type="submit"
                        title="Keluar Sistem"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-700/50 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>
