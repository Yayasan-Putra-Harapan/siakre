@php
    $authUser = auth()->user();
    $adminName = $authUser?->name ?? 'Administrator';
    $adminEmail = $authUser?->email ?? 'admin@putraharapan.sch.id';
    $initial = strtoupper(substr($adminName, 0, 1));
@endphp

<header x-data="{ mobileMenu: false, userDropdown: false }" class="sticky top-0 z-40 w-full glass-header select-none">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">

        <!-- Left Brand & Logotype (Editorial Institutional Identity) -->
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-white p-1 border border-[#E8E4DC] shadow-xs flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                    <img src="{{ asset('images/logo-putra-harapan.png') }}"
                         alt="Logo Putra Harapan"
                         class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-base font-bold tracking-tight text-[#0B2545] group-hover:text-[#00A2E9] transition-colors">SIAKRE</span>
                        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#0B2545] text-white uppercase tracking-wider">
                            Admin
                        </span>
                    </div>
                    <p class="text-[10px] font-semibold text-slate-500 tracking-tight leading-none">Yayasan Putra Harapan</p>
                </div>
            </a>
        </div>

        <!-- Center Desktop Navigation Pills (Editorial Leopold's Segmented Bar) -->
        <nav class="hidden lg:flex items-center gap-1 bg-[#F3EFE9] p-1 rounded-lg border border-[#E5DED5]">
            <!-- Dashboard -->
            <a href="{{ route('admin.dashboard') }}"
               class="nav-pill {{ request()->routeIs('admin.dashboard') ? 'active font-bold text-[#0B2545] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('admin.dashboard') ? 'text-[#00A2E9]' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span>Dashboard</span>
            </a>

            <!-- Manajemen Operator -->
            <a href="{{ route('admin.operators.index') }}"
               class="nav-pill {{ request()->routeIs('admin.operators.*') ? 'active font-bold text-[#0B2545] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('admin.operators.*') ? 'text-[#00A2E9]' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Manajemen Operator</span>
            </a>

            <!-- Pedoman Penilaian BAN-PDM -->
            <a href="{{ route('admin.regulations.index') }}"
               class="nav-pill {{ request()->routeIs('admin.regulations.*') ? 'active font-bold text-[#0B2545] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('admin.regulations.*') ? 'text-[#00A2E9]' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                <span>Pedoman BAN-PDM</span>
            </a>

            <!-- Monitoring Dokumen -->
            <a href="{{ route('admin.monitoring.index') }}"
               class="nav-pill {{ request()->routeIs('admin.monitoring.*') ? 'active font-bold text-[#0B2545] shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                <svg class="w-4 h-4 {{ request()->routeIs('admin.monitoring.*') ? 'text-[#00A2E9]' : 'text-slate-500' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Monitoring Dokumen</span>
                <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                    Prediksi
                </span>
            </a>
        </nav>

        <!-- Right Controls: Status, Bell & Profile Dropdown -->
        <div class="flex items-center gap-2.5">
            <!-- Status Badge -->
            <div class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50/80 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                <span>Sistem Siap</span>
            </div>

            <!-- Notification Bell -->
            @include('components.shared.notification-bell', ['accent' => '#00a2e9'])

            <!-- User Menu Popover -->
            <div class="relative" @click.outside="userDropdown = false">
                <button type="button"
                        @click="userDropdown = !userDropdown"
                        class="flex items-center gap-2 p-1.5 pr-2.5 rounded-xl border border-[#E8E4DC] bg-white hover:bg-[#F7F4EF] transition cursor-pointer shadow-2xs">
                    <div class="w-7 h-7 rounded-lg bg-[#0B2545] text-white font-bold flex items-center justify-center text-xs">
                        {{ $initial }}
                    </div>
                    <span class="hidden md:inline-block text-xs font-semibold text-slate-800 max-w-[120px] truncate">
                        {{ $adminName }}
                    </span>
                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                         :class="userDropdown ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <!-- Dropdown Menu -->
                <div x-show="userDropdown"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                     class="absolute right-0 mt-2 w-56 rounded-xl bg-white border border-[#E8E4DC] shadow-xl py-1 z-50"
                     style="display: none;">
                    <div class="px-3 py-2 border-b border-[#F1ECE5]">
                        <p class="text-xs font-bold text-slate-900 truncate">{{ $adminName }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $adminEmail }}</p>
                        <span class="inline-block mt-1 px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8] uppercase">
                            Administrator Yayasan
                        </span>
                    </div>

                    <div class="py-1">
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 hover:bg-[#F7F4EF] font-medium">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <span>Dashboard Utama</span>
                        </a>
                        <a href="{{ route('admin.operators.index') }}" class="flex items-center gap-2 px-3 py-1.5 text-xs text-slate-700 hover:bg-[#F7F4EF] font-medium">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                            <span>Kelola Akun Operator</span>
                        </a>
                    </div>

                    <div class="border-t border-[#F1ECE5] pt-1">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2 px-3 py-1.5 text-xs text-rose-600 hover:bg-rose-50 font-semibold cursor-pointer">
                                <svg class="w-3.5 h-3.5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Keluar / Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Mobile Hamburger Toggle (< lg) -->
            <button type="button"
                    @click="mobileMenu = !mobileMenu"
                    aria-label="Buka Menu"
                    class="lg:hidden p-2 rounded-xl border border-[#E8E4DC] bg-white hover:bg-[#F7F4EF] text-slate-700 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-show="!mobileMenu">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-show="mobileMenu" style="display: none;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile Drawer (< lg) -->
    <div x-show="mobileMenu"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="lg:hidden border-b border-[#E8E4DC] bg-[#FAF8F5]/98 backdrop-blur-md px-4 py-3 space-y-1 shadow-lg"
         style="display: none;">
        <a href="{{ route('admin.dashboard') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-[#0B2545] text-white' : 'text-slate-700 hover:bg-[#F1EDE7]' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span>Dashboard Utama</span>
        </a>

        <a href="{{ route('admin.operators.index') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('admin.operators.*') ? 'bg-[#0B2545] text-white' : 'text-slate-700 hover:bg-[#F1EDE7]' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>Manajemen Operator</span>
        </a>

        <a href="{{ route('admin.regulations.index') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('admin.regulations.*') ? 'bg-[#0B2545] text-white' : 'text-slate-700 hover:bg-[#F1EDE7]' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <span>Pedoman Penilaian BAN-PDM</span>
        </a>

        <a href="{{ route('admin.monitoring.index') }}"
           @click="mobileMenu = false"
           class="flex items-center justify-between px-3 py-2 rounded-lg text-xs font-semibold {{ request()->routeIs('admin.monitoring.*') ? 'bg-[#0B2545] text-white' : 'text-slate-700 hover:bg-[#F1EDE7]' }}">
            <div class="flex items-center gap-3">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Monitoring Dokumen</span>
            </div>
            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                Prediksi
            </span>
        </a>

        <div class="pt-2 border-t border-[#E8E4DC] flex items-center justify-between">
            <span class="text-xs text-slate-500 font-mono">{{ now()->translatedFormat('d M Y') }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                    Logout
                </button>
            </form>
        </div>
    </div>
</header>
