@php
    $opUser = auth()->user();
    $opUnit = $opUser?->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $opUser?->jenjang ?? \App\Enums\Jenjang::Sd;
    $opSchoolName = $opUnit?->displayName() ?? ($opUser?->effectiveSchoolName() ?? $opJenjang->displayUnitName());
    $opTheme = $opJenjang->themeColors();
    $opLogo = $opJenjang->logoPath();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Operator ' . $opJenjang->label()) - SIAKRE Putra Harapan</title>

    <!-- Google Fonts: Plus Jakarta Sans (Clean Modern UI Typography) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <!-- Vite CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')

    <style>
        :root {
            --op-primary: {{ $opTheme['primary'] }};
            --op-mid: {{ $opTheme['mid'] }};
            --op-dark: {{ $opTheme['dark'] }};
            --op-deep: {{ $opTheme['deep'] ?? $opTheme['dark'] }};
            --op-ink: {{ $opTheme['ink'] ?? $opTheme['dark'] }};
            --op-light: {{ $opTheme['light'] }};
            --op-bg-tint: {{ $opTheme['bg_tint'] ?? $opTheme['light'] }};
            --op-tint-100: {{ $opTheme['tint_100'] ?? $opTheme['light'] }};
            --op-tint-200: {{ $opTheme['tint_200'] ?? $opTheme['soft_border'] }};
            --op-tint-400: {{ $opTheme['tint_400'] ?? $opTheme['primary'] }};
            --op-border: {{ $opTheme['soft_border'] }};
            --op-hero-gradient: {{ $opTheme['hero_gradient'] ?? $opTheme['dark'] }};
            --op-hover-shadow: {{ $opTheme['hover_shadow'] ?? 'rgba(15, 23, 42, 0.08)' }};
            --op-ring-shadow: {{ $opTheme['ring_shadow'] ?? 'rgba(37, 99, 235, 0.16)' }};
            --op-brand-red: {{ $opTheme['brand_red'] ?? '#DC2626' }};
        }
    </style>
</head>
<body class="operator-shell antialiased font-sans text-slate-800 flex flex-col min-h-screen">

    <!-- Frozen Top Navigation Bar (Always Visible While Scrolling Down) -->
    @includeFirst(["components.operator.{$opJenjang->value}.top-nav", 'components.operator.top-nav'], [
        'opUser' => $opUser,
        'opJenjang' => $opJenjang,
        'opSchoolName' => $opSchoolName,
        'opTheme' => $opTheme,
        'opLogo' => $opLogo
    ])

    <!-- Spacer so page content starts cleanly below fixed 64px top navbar -->
    <div class="h-16 shrink-0" aria-hidden="true"></div>

    <!-- Main Workspace Area -->
    <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        <!-- Toast Notifications -->
        @include('components.admin.toast')

        <!-- Dynamic Page Content -->
        @yield('content')
    </main>

    <!-- Floating Back-to-Top Button -->
    <button type="button"
            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="floating-top-btn"
            style="background-color: {{ $opTheme['primary'] }};"
            title="Kembali ke atas"
            aria-label="Kembali ke atas">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" />
        </svg>
    </button>

    <!-- Clean Minimal Footer -->
    <footer class="mt-auto border-t border-slate-200/80 bg-white py-6 text-xs text-slate-500">
        <div class="w-full px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-white p-1 border border-slate-200 shrink-0 flex items-center justify-center overflow-hidden">
                    <img src="{{ $opLogo }}" alt="Logo {{ $opJenjang->label() }}" class="w-full h-full object-contain">
                </div>
                <div>
                    <p class="font-bold text-slate-900">SIAKRE &mdash; {{ $opSchoolName }}</p>
                    <p class="text-[11px] text-slate-400">Portal Akreditasi &amp; Arsip Sekolah</p>
                </div>
            </div>
            <p class="text-[11px] text-slate-400">
                Yayasan Putra Harapan &bull; &copy; {{ date('Y') }}
            </p>
        </div>
    </footer>

    @include('components.shared.file-preview-modal', ['accent' => $opTheme['primary'], 'accentDark' => $opTheme['dark']])
    @include('components.shared.confirm-modal', ['accent' => $opTheme['primary'], 'accentDark' => $opTheme['dark']])

    @stack('scripts')
</body>
</html>
