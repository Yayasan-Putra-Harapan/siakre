<!-- Mobile Sticky Top Bar -->
<header class="lg:hidden sticky top-0 z-40 bg-white/95 backdrop-blur-md text-slate-800 shadow-xs border-b border-slate-200">
    <div class="flex items-center justify-between px-4 h-16">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
            <div class="w-9 h-9 bg-white rounded-lg p-1 border border-slate-200 shadow-xs shrink-0 flex items-center justify-center">
                <img src="{{ asset('images/logo-putra-harapan.png') }}"
                     alt="Logo Putra Harapan"
                     class="w-full h-full object-contain">
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                    <span class="font-bold text-sm text-slate-900 tracking-tight">SIAKRE</span>
                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-600 text-white uppercase">Admin</span>
                </div>
                <span class="block text-[10px] text-slate-500 leading-none truncate">Sistem Akreditasi Internal</span>
            </div>
        </a>

        <div class="flex items-center gap-2 shrink-0">
            @include('components.shared.notification-bell', ['accent' => '#0284c7'])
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
     x-transition:enter="transition-opacity ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition-opacity ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 lg:hidden"
     @click="mobileMenuOpen = false"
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
            <img src="{{ asset('images/logo-putra-harapan.png') }}" alt="Logo" class="w-8 h-8 object-contain bg-white rounded-lg p-0.5">
            <span class="font-bold text-white text-sm">Menu SIAKRE</span>
        </div>
        <button @click="mobileMenuOpen = false" class="p-1.5 text-slate-400 hover:text-white rounded-lg hover:bg-slate-800 transition cursor-pointer">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="px-5 py-4 bg-slate-800/40 border-b border-slate-800 flex items-center gap-3">
        <div class="w-9 h-9 rounded-lg bg-blue-600 text-white font-bold flex items-center justify-center text-xs shadow-xs">
            {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
        </div>
        <div class="min-w-0">
            <p class="text-xs font-semibold text-white truncate">{{ auth()->user()->name ?? 'Admin' }}</p>
            <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email ?? '' }}</p>
        </div>
    </div>

    <nav class="flex-1 px-4 py-5 space-y-1 overflow-y-auto">
        <a href="{{ route('admin.dashboard') }}"
           @click="mobileMenuOpen = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-white font-semibold border-l-2 border-blue-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-blue-400' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('admin.operators.index') }}"
           @click="mobileMenuOpen = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.operators.*') ? 'bg-slate-800 text-white font-semibold border-l-2 border-blue-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.operators.*') ? 'text-blue-400' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>Manajemen Operator</span>
        </a>

        <a href="{{ route('admin.monitoring.index') }}"
           @click="mobileMenuOpen = false"
           class="flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.monitoring.*') ? 'bg-slate-800 text-white font-semibold border-l-2 border-blue-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
            <div class="flex items-center gap-3">
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.monitoring.*') ? 'text-blue-400' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Monitoring Dokumen</span>
            </div>
            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-400/20 text-amber-300">Prediksi</span>
        </a>

        <a href="{{ route('admin.regulations.index') }}"
           @click="mobileMenuOpen = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.regulations.*') ? 'bg-slate-800 text-white font-semibold border-l-2 border-blue-500' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
            <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.regulations.*') ? 'text-blue-400' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <span>Peraturan Penilaian</span>
        </a>
    </nav>

    <div class="p-4 bg-[#08101E] border-t border-slate-800">
        <form method="POST"
              action="{{ route('logout') }}"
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

<!-- Mobile Bottom Tab Bar -->
<nav class="lg:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-md border-t border-slate-200 z-30 px-2 py-1.5 grid grid-cols-4 gap-1">
    <a href="{{ route('admin.dashboard') }}"
       class="flex flex-col items-center justify-center py-1 rounded-lg transition {{ request()->routeIs('admin.dashboard') ? 'text-blue-600 font-semibold' : 'text-slate-500 hover:text-slate-800' }}">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
        </svg>
        <span class="text-[10px] mt-0.5 truncate">Beranda</span>
    </a>

    <a href="{{ route('admin.operators.index') }}"
       class="flex flex-col items-center justify-center py-1 rounded-lg transition {{ request()->routeIs('admin.operators.*') ? 'text-blue-600 font-semibold' : 'text-slate-500 hover:text-slate-800' }}">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
        <span class="text-[10px] mt-0.5 truncate">Operator</span>
    </a>

    <a href="{{ route('admin.monitoring.index') }}"
       class="flex flex-col items-center justify-center py-1 rounded-lg transition {{ request()->routeIs('admin.monitoring.*') ? 'text-blue-600 font-semibold' : 'text-slate-500 hover:text-slate-800' }}">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <span class="text-[10px] mt-0.5 truncate">Monitoring</span>
    </a>

    <a href="{{ route('admin.regulations.index') }}"
       class="flex flex-col items-center justify-center py-1 rounded-lg transition {{ request()->routeIs('admin.regulations.*') ? 'text-blue-600 font-semibold' : 'text-slate-500 hover:text-slate-800' }}">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
        </svg>
        <span class="text-[10px] mt-0.5 truncate">Peraturan</span>
    </a>
</nav>
