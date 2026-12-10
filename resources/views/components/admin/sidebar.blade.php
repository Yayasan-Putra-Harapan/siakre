<aside
    class="hidden lg:flex lg:flex-col lg:fixed lg:inset-y-0 z-30 bg-[#0B1528] text-slate-300 border-r border-slate-800 transition-all duration-300 ease-out select-none"
    :class="sidebarCollapsed ? 'lg:w-20' : 'lg:w-72'">

    <!-- Top Brand & Collapse Toggle -->
    <div class="h-16 flex items-center justify-between px-4 border-b border-slate-800/80 bg-[#08101E]">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0 overflow-hidden">
            <div class="w-10 h-10 rounded-xl bg-white p-1.5 shadow-xs border border-slate-700 shrink-0 flex items-center justify-center">
                <img src="{{ asset('images/logo-putra-harapan.png') }}"
                     alt="Logo Putra Harapan"
                     class="w-full h-full object-contain">
            </div>
            <div class="min-w-0 transition-opacity duration-200" x-show="!sidebarCollapsed" x-transition.opacity>
                <div class="flex items-center gap-2">
                    <span class="text-base font-bold tracking-tight text-white">SIAKRE</span>
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-600 text-white uppercase tracking-wider">
                        Admin
                    </span>
                </div>
                <p class="text-[11px] text-slate-400 font-medium truncate">Sistem Akreditasi Internal</p>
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
            Pusat Kendali
        </div>

        <!-- Dashboard -->
        <a href="{{ route('admin.dashboard') }}"
           title="Dashboard Utama"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-white font-semibold shadow-xs border-l-2 border-blue-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span class="truncate" x-show="!sidebarCollapsed">Dashboard</span>
        </a>

        <!-- Manajemen Operator -->
        <a href="{{ route('admin.operators.index') }}"
           title="Manajemen Akun Operator"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.operators.*') ? 'bg-slate-800 text-white font-semibold shadow-xs border-l-2 border-blue-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.operators.*') ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span class="truncate" x-show="!sidebarCollapsed">Manajemen Operator</span>
        </a>

        <div class="pt-5 px-3 pb-2 text-[10px] font-bold tracking-widest text-slate-500 uppercase" x-show="!sidebarCollapsed">
            Akreditasi &amp; Prediksi
        </div>

        <!-- Monitoring Dokumen -->
        <a href="{{ route('admin.monitoring.index') }}"
           title="Monitoring Dokumen Prediksi"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.monitoring.*') ? 'bg-slate-800 text-white font-semibold shadow-xs border-l-2 border-blue-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.monitoring.*') ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <div class="flex-1 flex items-center justify-between min-w-0 gap-2" x-show="!sidebarCollapsed">
                <span class="truncate">Monitoring Dokumen</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-400/20 text-amber-300 border border-amber-400/30 shrink-0">
                    Prediksi
                </span>
            </div>
        </a>

        <!-- Drive Sekolah (Read-Only) -->
        <a href="{{ route('admin.drives.index') }}"
           title="Drive Sekolah Per Lembaga"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.drives.*') ? 'bg-slate-800 text-white font-semibold shadow-xs border-l-2 border-blue-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.drives.*') ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
            </svg>
            <div class="flex-1 flex items-center justify-between min-w-0 gap-2" x-show="!sidebarCollapsed">
                <span class="truncate">Drive Sekolah</span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-400/20 text-blue-300 border border-blue-400/30 shrink-0">
                    Pantau
                </span>
            </div>
        </a>

        <!-- Peraturan Penilaian -->
        <a href="{{ route('admin.regulations.index') }}"
           title="Peraturan Penilaian"
           class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.regulations.*') ? 'bg-slate-800 text-white font-semibold shadow-xs border-l-2 border-blue-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.regulations.*') ? 'text-blue-400' : 'text-slate-400 group-hover:text-white' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <span class="truncate" x-show="!sidebarCollapsed">Peraturan Penilaian</span>
        </a>
    </nav>

    <!-- Bottom Profile & Logout -->
    <div class="p-3 border-t border-slate-800/80 bg-[#08101E]">
        <div class="flex items-center gap-3 p-2 rounded-xl bg-slate-800/50 border border-slate-700/50">
            <div class="w-8 h-8 rounded-lg bg-blue-600 text-white font-bold flex items-center justify-center text-xs shrink-0">
                {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
            </div>
            <div class="min-w-0 flex-1" x-show="!sidebarCollapsed">
                <p class="text-xs font-semibold text-white truncate">{{ auth()->user()->name ?? 'Administrator' }}</p>
                <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email ?? '' }}</p>
            </div>
            <form method="POST"
                  action="{{ route('logout') }}"
                  x-show="!sidebarCollapsed"
                  data-confirm="Apakah Anda yakin ingin keluar dari sistem SIAKRE?"
                  data-confirm-title="Konfirmasi Keluar"
                  data-confirm-button="Ya, Keluar"
                  data-confirm-variant="warning">
                @csrf
                <button type="submit"
                        title="Keluar dari sistem"
                        class="p-1.5 text-slate-400 hover:text-rose-400 hover:bg-slate-700/50 rounded-lg transition shrink-0 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>
