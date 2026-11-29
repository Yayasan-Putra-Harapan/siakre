<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') - SIAKRE Putra Harapan</title>

    <!-- Google Fonts: Cormorant Garamond (Editorial Serif) & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <!-- Chart.js (for visual telemetry) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- Vite CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="h-full antialiased font-sans text-slate-800 bg-[#FAF8F5] flex flex-col min-h-screen">

    <!-- Top Navigation Bar (Apotheke & Leopold's Editorial Style - No Side Navbar) -->
    @include('components.admin.top-nav')

    <!-- Main Workspace Area -->
    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        <!-- Toast Notifications -->
        @include('components.admin.toast')

        <!-- Dynamic Page Content -->
        @yield('content')
    </main>

    <!-- Floating Back-to-Top Button (Direct Leopold's Spezialkräuter Video Reference) -->
    <button type="button"
            onclick="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="floating-top-btn"
            title="Kembali ke atas"
            aria-label="Kembali ke atas">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" />
        </svg>
    </button>

    <!-- Refined Editorial Institutional Footer -->
    <footer class="mt-auto border-t border-[#E8E4DC] bg-white/70 backdrop-blur-xs py-7 text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
            <div class="flex items-center gap-3">
                <div class="w-7 h-7 rounded-md bg-white p-0.5 border border-[#E8E4DC] shrink-0">
                    <img src="{{ asset('images/logo-putra-harapan.png') }}" alt="Logo" class="w-full h-full object-contain">
                </div>
                <div>
                    <p class="font-bold text-slate-800 tracking-tight">SIAKRE &mdash; Yayasan Putra Harapan</p>
                    <p class="text-[11px] text-slate-400">Lembaga Pengembangan Anak (TPA, PAUD, TK, SD, SMP, SMA)</p>
                </div>
            </div>
            <p class="font-normal text-slate-400 text-[11px]">
                Sistem Pengarsipan Dokumen &amp; Prediksi Akreditasi SAW BAN-PDM &bull; &copy; {{ date('Y') }}
            </p>
        </div>
    </footer>

    @include('components.shared.file-preview-modal', ['accent' => '#00a2e9', 'accentDark' => '#0b2545'])
    @include('components.shared.confirm-modal', ['accent' => '#00a2e9', 'accentDark' => '#0b2545'])

    @stack('scripts')
</body>
</html>
