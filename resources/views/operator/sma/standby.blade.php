@php
    $opUnit = $operator->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opTheme = $opJenjang->themeColors();
    $opLogo = $opJenjang->logoPath();
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Operator - SIAKRE Putra Harapan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#FAFAFA] flex flex-col justify-between p-4 sm:p-8 font-sans antialiased text-slate-800">

    <div class="max-w-lg mx-auto w-full my-auto">
        <div class="thunderbird-card p-6 sm:p-8 text-center space-y-5">
            <div class="w-16 h-16 bg-white rounded-2xl p-2 mx-auto border border-slate-200 flex items-center justify-center">
                <img src="{{ $opLogo }}"
                     alt="Logo {{ $opJenjang->label() }}"
                     class="w-full h-full object-contain rounded-lg">
            </div>

            <div class="space-y-1.5">
                <span class="inline-block px-3 py-0.5 rounded-full text-xs font-bold border"
                      style="background-color: {{ $opTheme['light'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }}; border-color: {{ $opTheme['soft_border'] }};">
                    Operator {{ $opJenjang->label() }} &bull; {{ $operator->effectiveSchoolName() }}
                </span>

                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                    Halo, {{ $operator->name }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Akun operator Anda sudah aktif dan siap digunakan.
                </p>
            </div>

            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-left space-y-2 text-xs">
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Sekolah:</span>
                    <span class="font-bold text-slate-900 text-right">{{ $operator->effectiveSchoolName() }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">NPSN:</span>
                    <span class="font-mono text-slate-700">{{ $operator->npsn ?: '-' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Status:</span>
                    <span class="font-bold text-emerald-600">Aktif</span>
                </div>
            </div>

            <div class="pt-2 flex items-center justify-center gap-3">
                <a href="{{ route('operator.dashboard') }}"
                   class="py-2.5 px-5 rounded-xl text-white font-bold text-xs transition"
                   style="background-color: {{ $opTheme['primary'] }};">
                    Buka Dashboard &rarr;
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="py-2.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs transition cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <footer class="text-center text-xs text-slate-400 py-3">
        &copy; {{ date('Y') }} SIAKRE &mdash; Sistem Akreditasi Internal &amp; Pengarsipan Dokumen Yayasan Putra Harapan. Hak Cipta Dilindungi.
    </footer>
</body>
</html>
