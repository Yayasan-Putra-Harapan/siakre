@php
    $authUser = auth()->user();
    $adminName = $authUser?->name ?? 'Administrator';
    $adminEmail = $authUser?->email ?? 'admin@putraharapan.sch.id';
    $initial = strtoupper(substr($adminName, 0, 1));
@endphp

<header x-data="{ mobileMenu: false, userDropdown: false }"
        @notif-opened.window="mobileMenu = false; userDropdown = false"
        class="fixed top-0 inset-x-0 z-40 w-full glass-header select-none">
    <div class="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">

        <!-- Left Brand & Logotype (Yayasan Putra Harapan Cobalt Identity) -->
        <div class="flex items-center gap-3 shrink-0">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-[#EEF4FF] p-1 border border-[#C9DCFE] shadow-2xs flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                    <img src="{{ asset('images/logo-putra-harapan.png') }}"
                         alt="Logo Putra Harapan"
                         class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-base font-extrabold tracking-tight text-[#051847] group-hover:text-[#2563EB] transition-colors">SIAKRE</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-[#2563EB] text-white uppercase tracking-wider shadow-2xs">
                            Admin
                        </span>
                    </div>
                    <p class="text-[10px] font-semibold text-slate-500 tracking-tight leading-none mt-0.5">Sistem Akreditasi Internal</p>
                </div>
            </a>
        </div>

        <!-- Center Desktop Navigation Pills (Pinterest Blue Design System) -->
        <nav class="hidden lg:flex items-center gap-1 bg-[#EEF4FF] p-1 rounded-xl border border-[#DCE5F6] overflow-x-auto no-scrollbar">
            <!-- Dashboard -->
            @php $isDash = request()->routeIs('admin.dashboard'); @endphp
            <a href="{{ route('admin.dashboard') }}"
               class="nav-pill whitespace-nowrap {{ $isDash ? 'active font-bold' : '' }}">
                <svg class="w-4 h-4 shrink-0 {{ $isDash ? 'text-white' : 'text-[#2563EB]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span>Dashboard</span>
            </a>

            <!-- Manajemen Operator -->
            @php $isOps = request()->routeIs('admin.operators.*'); @endphp
            <a href="{{ route('admin.operators.index') }}"
               class="nav-pill whitespace-nowrap {{ $isOps ? 'active font-bold' : '' }}">
                <svg class="w-4 h-4 shrink-0 {{ $isOps ? 'text-white' : 'text-[#2563EB]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Manajemen Operator</span>
            </a>

            <!-- Pedoman Penilaian BAN-PDM -->
            @php $isRegs = request()->routeIs('admin.regulations.*'); @endphp
            <a href="{{ route('admin.regulations.index') }}"
               class="nav-pill whitespace-nowrap {{ $isRegs ? 'active font-bold' : '' }}">
                <svg class="w-4 h-4 shrink-0 {{ $isRegs ? 'text-white' : 'text-[#2563EB]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                <span>Pedoman BAN-PDM</span>
            </a>

            <!-- Monitoring Dokumen -->
            @php $isMon = request()->routeIs('admin.monitoring.*'); @endphp
            <a href="{{ route('admin.monitoring.index') }}"
               class="nav-pill whitespace-nowrap {{ $isMon ? 'active font-bold' : '' }}">
                <svg class="w-4 h-4 shrink-0 {{ $isMon ? 'text-white' : 'text-[#2563EB]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Monitoring Dokumen</span>
                <span class="hidden xl:inline-flex px-1.5 py-0.2 rounded text-[10px] font-bold {{ $isMon ? 'bg-white/20 text-white border border-white/30' : 'bg-white text-[#1B4CB8] border border-[#C9DCFE]' }}">
                    Prediksi
                </span>
            </a>

            <!-- Drive Sekolah (Read-Only Monitoring per Lembaga) -->
            @php $isDrive = request()->routeIs('admin.drives.*'); @endphp
            <a href="{{ route('admin.drives.index') }}"
               class="nav-pill whitespace-nowrap {{ $isDrive ? 'active font-bold' : '' }}">
                <svg class="w-4 h-4 shrink-0 {{ $isDrive ? 'text-white' : 'text-[#2563EB]' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                </svg>
                <span>Drive Sekolah</span>
            </a>
        </nav>

        <!-- Right Controls: Status, Bell & Profile Dropdown -->
        <div class="flex items-center gap-2 shrink-0">
            <!-- Status Badge -->
            <div class="hidden 2xl:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#EEF4FF] border border-[#C9DCFE] text-[#0F327F] text-xs font-semibold whitespace-nowrap shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB] animate-pulse"></span>
                <span>Sistem Siap</span>
            </div>

            <!-- Notification Bell -->
            @include('components.shared.notification-bell', ['accent' => '#2563EB', 'accentDark' => '#051847'])

            <!-- User Menu Popover -->
            <div class="relative" @click.outside="userDropdown = false">
                <button type="button"
                        @click="if (!userDropdown) { $dispatch('close-popovers'); mobileMenu = false; } userDropdown = !userDropdown"
                        class="flex items-center gap-2 p-1.5 pr-2.5 rounded-xl border border-[#DCE5F6] bg-white hover:bg-[#EEF4FF] transition cursor-pointer shadow-2xs whitespace-nowrap">
                    <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-[#0F327F] to-[#2563EB] text-white font-bold flex items-center justify-center text-xs shadow-2xs shrink-0">
                        {{ $initial }}
                    </div>
                    <span class="hidden md:inline-block text-xs font-semibold text-[#051847] max-w-[180px] truncate">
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
                     class="absolute right-0 mt-2 w-56 max-w-[calc(100vw-4.5rem)] sm:max-w-none rounded-xl bg-white border border-[#DCE5F6] shadow-xl py-1 z-50"
                     style="display: none;">
                    <div class="px-3 py-2.5 border-b border-[#EDF2FC] bg-[#F5F8FE]/70">
                        <p class="text-xs font-bold text-[#051847] truncate">{{ $adminName }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $adminEmail }}</p>
                        <span class="inline-block mt-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE] uppercase">
                            Administrator Yayasan
                        </span>
                    </div>

                    <div class="py-1">
                        <a href="{{ route('admin.profile.edit') }}"
                           @click="userDropdown = false"
                           class="flex items-center gap-2.5 px-3 py-2 text-xs font-semibold transition {{ request()->routeIs('admin.profile.*') ? 'bg-[#EEF4FF] text-[#1B4CB8]' : 'text-slate-700 hover:bg-[#EEF4FF] hover:text-[#051847]' }}">
                            <svg class="w-4 h-4 text-[#2563EB] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <span>Profil Saya</span>
                        </a>
                    </div>

                    <div class="border-t border-[#EDF2FC] pt-1">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 text-xs text-rose-600 hover:bg-rose-50 font-semibold cursor-pointer transition">
                                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                    @click="if (!mobileMenu) { $dispatch('close-popovers'); userDropdown = false; } mobileMenu = !mobileMenu"
                    aria-label="Buka Menu"
                    class="lg:hidden p-2 rounded-xl border border-[#DCE5F6] bg-white hover:bg-[#EEF4FF] text-[#051847] transition cursor-pointer">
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
         class="lg:hidden max-h-[calc(100vh-4rem)] overflow-y-auto border-b border-[#DCE5F6] bg-white/98 backdrop-blur-md px-4 py-3 space-y-1 shadow-lg"
         style="display: none;">
        <a href="{{ route('admin.dashboard') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-[#2563EB] text-white' : 'text-[#051847] hover:bg-[#EEF4FF]' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
            </svg>
            <span>Dashboard Utama</span>
        </a>

        <a href="{{ route('admin.operators.index') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold {{ request()->routeIs('admin.operators.*') ? 'bg-[#2563EB] text-white' : 'text-[#051847] hover:bg-[#EEF4FF]' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>Manajemen Operator</span>
        </a>

        <a href="{{ route('admin.regulations.index') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold {{ request()->routeIs('admin.regulations.*') ? 'bg-[#2563EB] text-white' : 'text-[#051847] hover:bg-[#EEF4FF]' }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
            <span>Pedoman Penilaian BAN-PDM</span>
        </a>

        <a href="{{ route('admin.monitoring.index') }}"
           @click="mobileMenu = false"
           class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold {{ request()->routeIs('admin.monitoring.*') ? 'bg-[#2563EB] text-white' : 'text-[#051847] hover:bg-[#EEF4FF]' }}">
            <div class="flex items-center gap-3">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Monitoring Dokumen</span>
            </div>
            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                Prediksi
            </span>
        </a>

        <a href="{{ route('admin.drives.index') }}"
           @click="mobileMenu = false"
           class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold {{ request()->routeIs('admin.drives.*') ? 'bg-[#2563EB] text-white' : 'text-[#051847] hover:bg-[#EEF4FF]' }}">
            <div class="flex items-center gap-3">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                </svg>
                <span>Drive Sekolah</span>
            </div>
            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                Pantau
            </span>
        </a>

        <div class="pt-2 border-t border-[#DCE5F6] flex items-center justify-between gap-3">
            <a href="{{ route('admin.profile.edit') }}"
               @click="mobileMenu = false"
               class="inline-flex items-center gap-2 text-xs font-semibold text-[#1B4CB8] hover:underline">
                <svg class="w-4 h-4 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>Profil Saya</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                    Logout
                </button>
            </form>
        </div>
    </div>
</header>
