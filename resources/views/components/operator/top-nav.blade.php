@php
    $authUser = auth()->user();
    $opUnit = $opUser?->resolvedSchoolUnit();
    $opUnitBadge = $opUnit?->displayCode() ?: $opJenjang->label();
    $opName = $opUser?->name ?? 'Operator Sekolah';
    $opEmail = $opUser?->email ?? '';
    $initial = strtoupper(substr($opName, 0, 1));
@endphp

<header x-data="{ mobileMenu: false, userDropdown: false }"
        @notif-opened.window="mobileMenu = false; userDropdown = false"
        class="fixed top-0 inset-x-0 z-50 w-full operator-glass-nav select-none">
    <div class="w-full px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">

        <!-- Left Brand & Unit Logotype -->
        <div class="flex items-center gap-3">
            <a href="{{ route('operator.dashboard') }}" class="flex items-center gap-2.5 group">
                <div class="w-9 h-9 rounded-xl bg-white p-1 border border-slate-200 shadow-2xs flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                    <img src="{{ $opLogo }}"
                         alt="Logo {{ $opJenjang->label() }}"
                         class="w-full h-full object-contain rounded-md">
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-base font-extrabold tracking-tight text-slate-900 leading-none">SIAKRE</span>
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold text-white uppercase leading-none"
                              style="background-color: {{ $opTheme['primary'] }};">
                            {{ $opUnitBadge }}
                        </span>
                    </div>
                    <p class="text-[11px] font-medium text-slate-500 leading-none mt-1 truncate max-w-[150px] sm:max-w-[220px]">
                        Sistem Akreditasi Internal
                    </p>
                </div>
            </a>
        </div>

        <!-- Center Desktop Navigation Pills (Clear Simple Language) -->
        <nav class="hidden lg:flex items-center gap-1 bg-slate-100/80 p-1 rounded-xl border border-slate-200/70">
            <!-- Beranda / Dashboard -->
            <a href="{{ route('operator.dashboard') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition {{ request()->routeIs('operator.dashboard') ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
               @if(request()->routeIs('operator.dashboard')) style="color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};" @endif>
                <svg class="w-4 h-4"
                     style="color: {{ request()->routeIs('operator.dashboard') ? $opTheme['mid'] : '#94a3b8' }};"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span>Dashboard</span>
            </a>

            <!-- Drive Arsip -->
            <a href="{{ route('operator.drive.index') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition {{ request()->routeIs('operator.drive.*') ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
               @if(request()->routeIs('operator.drive.*')) style="color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};" @endif>
                <svg class="w-4 h-4"
                     style="color: {{ request()->routeIs('operator.drive.*') ? $opTheme['mid'] : '#94a3b8' }};"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                </svg>
                <span>{{ $opJenjang->driveLabel() }}</span>
            </a>

            <!-- Simulasi Nilai -->
            <a href="{{ route('operator.predictions.index') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition {{ request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions') ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
               @if(request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions')) style="color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};" @endif>
                <svg class="w-4 h-4"
                     style="color: {{ request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions') ? $opTheme['mid'] : '#94a3b8' }};"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                <span>{{ $opJenjang->simulationLabel() }}</span>
            </a>

            <!-- Riwayat & Hasil -->
            <a href="{{ route('operator.predictions.history') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition {{ request()->routeIs('operator.predictions.history', 'operator.predictions.show') ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
               @if(request()->routeIs('operator.predictions.history', 'operator.predictions.show')) style="color: {{ $opTheme['deep'] ?? $opTheme['dark'] }};" @endif>
                <svg class="w-4 h-4"
                     style="color: {{ request()->routeIs('operator.predictions.history', 'operator.predictions.show') ? $opTheme['mid'] : '#94a3b8' }};"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ $opJenjang->historyLabel() }}</span>
            </a>
        </nav>

        <!-- Right Controls: Notifications & Profile/Logout Popover -->
        <div class="flex items-center gap-2.5">
            <!-- Notification Bell -->
            @include('components.shared.notification-bell', ['accent' => $opTheme['primary'], 'accentDark' => $opTheme['dark']])

            <!-- User Profile + Logout Popover -->
            <div class="relative" @click.outside="userDropdown = false">
                <button type="button"
                        @click="if (!userDropdown) { $dispatch('close-popovers'); mobileMenu = false; } userDropdown = !userDropdown"
                        class="op-hover-border flex items-center gap-2 p-1.5 pr-2.5 rounded-xl border border-slate-200 bg-white transition cursor-pointer shadow-2xs">
                    <div class="w-7 h-7 rounded-lg font-bold flex items-center justify-center text-xs text-white"
                         style="background-color: {{ $opTheme['primary'] }};">
                        {{ $initial }}
                    </div>
                    <span class="hidden md:inline-block text-xs font-semibold text-slate-800 max-w-[120px] truncate">
                        {{ $opName }}
                    </span>
                    <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200"
                         :class="userDropdown ? 'rotate-180' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <!-- Dropdown Menu: Strictly Profile Info + Logout -->
                <div x-show="userDropdown"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                     class="absolute right-0 mt-2 w-64 max-w-[calc(100vw-4.5rem)] sm:max-w-none rounded-2xl bg-white border border-slate-200 shadow-xl py-1.5 z-50 overflow-hidden"
                     style="display: none;">
                    <div class="px-4 py-3.5 space-y-1" style="background-color: {{ $opTheme['light'] }};">
                        <p class="text-xs font-bold text-slate-900 truncate">{{ $opName }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $opEmail }}</p>
                        @if ($opSchoolName)
                            <p class="text-[11px] font-medium text-slate-700 truncate">{{ $opSchoolName }}</p>
                        @endif
                        <div class="flex flex-wrap items-center gap-1.5 pt-1.5">
                            <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold border"
                                  style="background-color: #ffffff; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }}; border-color: {{ $opTheme['soft_border'] }};">
                                Operator {{ $opJenjang->label() }}
                            </span>
                            @if ($opUser?->npsn)
                                <span class="text-[10px] text-slate-500 font-mono">NPSN: {{ $opUser->npsn }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-1">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="op-hover-row w-full flex items-center gap-2.5 px-4 py-2.5 text-xs font-bold cursor-pointer transition"
                                    style="color: {{ $opTheme['dark'] }};">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                    class="lg:hidden p-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition cursor-pointer">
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
         class="lg:hidden border-b border-slate-200 bg-white px-4 py-3 space-y-1 shadow-lg"
         style="display: none;">
        <a href="{{ route('operator.dashboard') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold {{ request()->routeIs('operator.dashboard') ? 'text-white' : 'text-slate-700 hover:bg-slate-50' }}"
           @if(request()->routeIs('operator.dashboard')) style="background-color: {{ $opTheme['primary'] }};" @endif>
            <span>Dashboard</span>
        </a>

        <a href="{{ route('operator.drive.index') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold {{ request()->routeIs('operator.drive.*') ? 'text-white' : 'text-slate-700 hover:bg-slate-50' }}"
           @if(request()->routeIs('operator.drive.*')) style="background-color: {{ $opTheme['primary'] }};" @endif>
            <span>{{ $opJenjang->driveLabel() }}</span>
        </a>

        <a href="{{ route('operator.predictions.index') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold {{ request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions') ? 'text-white' : 'text-slate-700 hover:bg-slate-50' }}"
           @if(request()->routeIs('operator.predictions.index', 'operator.predictions.documents', 'operator.predictions.questions')) style="background-color: {{ $opTheme['primary'] }};" @endif>
            <span>{{ $opJenjang->simulationLabel() }}</span>
        </a>

        <a href="{{ route('operator.predictions.history') }}"
           @click="mobileMenu = false"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold {{ request()->routeIs('operator.predictions.history', 'operator.predictions.show') ? 'text-white' : 'text-slate-700 hover:bg-slate-50' }}"
           @if(request()->routeIs('operator.predictions.history', 'operator.predictions.show')) style="background-color: {{ $opTheme['primary'] }};" @endif>
            <span>{{ $opJenjang->historyLabel() }}</span>
        </a>
    </div>
</header>
