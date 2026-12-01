<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') - SIAKRE Putra Harapan</title>

    <!-- Google Fonts: Plus Jakarta Sans (Clean Modern Geometric Sans) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <!-- Chart.js (for visual telemetry) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- Vite CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="antialiased font-sans text-[#051847] bg-[#F5F8FE] flex flex-col min-h-screen selection:bg-[#C9DCFE] selection:text-[#051847]">

    <!-- Frozen Translucent Top Navigation Bar (Always Visible While Scrolling) -->
    @include('components.admin.top-nav')

    <!-- Spacer so page content starts cleanly below fixed 64px top navbar -->
    <div class="h-16 shrink-0" aria-hidden="true"></div>

    <!-- Main Workspace Area -->
    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        <!-- Toast Notifications -->
        @include('components.admin.toast')

        <!-- Dynamic Page Content -->
        @yield('content')
    </main>

    <!-- Floating Back-to-Top Button -->
    <button type="button"
            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="floating-top-btn"
            title="Kembali ke atas"
            aria-label="Kembali ke atas">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" />
        </svg>
    </button>

    <!-- Refined Institutional Footer -->
    <footer class="mt-auto border-t border-[#DCE5F6] bg-white/85 backdrop-blur-xs py-7 text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-[#EEF4FF] p-1 border border-[#C9DCFE] shrink-0">
                    <img src="{{ asset('images/logo-putra-harapan.png') }}" alt="Logo" class="w-full h-full object-contain">
                </div>
                <div>
                    <p class="font-bold text-[#051847] tracking-tight">SIAKRE &mdash; Yayasan Putra Harapan</p>
                    <p class="text-[11px] text-slate-500">Lembaga Pengembangan Anak (TPA, PAUD, TK, SD, SMP, SMA)</p>
                </div>
            </div>
            <p class="font-normal text-slate-400 text-[11px]">
                Sistem Pengarsipan Dokumen &amp; Prediksi Akreditasi SAW BAN-PDM &bull; &copy; {{ date('Y') }}
            </p>
        </div>
    </footer>

    @include('components.shared.file-preview-modal', ['accent' => '#2563EB', 'accentDark' => '#051847'])
    @include('components.shared.confirm-modal', ['accent' => '#2563EB', 'accentDark' => '#051847'])

    @stack('scripts')
</body>
</html>
