<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk ke Portal - SIAKRE Yayasan Putra Harapan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF8F5] flex items-center justify-center p-4 sm:p-8 lg:p-10 font-sans antialiased text-slate-800 selection:bg-[#EBF8FD] selection:text-[#0B2545]"
      x-data="{ showPassword: false }">

    <!-- Centered Spacious Yayasan Portal Login Card (No Header) -->
    <div class="w-full max-w-5xl editorial-hero border border-[#E8E4DC] shadow-xl shadow-[#0B2545]/8 grid grid-cols-1 lg:grid-cols-12">

        <!-- Left Yayasan Branding Showcase (Heritage Navy & Bright Cyan from Yayasan Logo) -->
        <div class="lg:col-span-5 hero-dark-side p-8 sm:p-10 lg:p-11 flex flex-col justify-between relative overflow-hidden">
            <!-- Subtle Institutional Glow -->
            <div class="absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-[#00A2E9]/14 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 space-y-6">
                <!-- Foundation Crest & Identity -->
                <div class="flex items-center gap-3.5">
                    <div class="w-14 h-14 rounded-2xl bg-white p-1.5 shadow-md border border-white/20 shrink-0 flex items-center justify-center">
                        <img src="{{ asset('images/logo-putra-harapan.png') }}"
                             alt="Logo Lembaga Pengembangan Anak Putra Harapan"
                             class="w-full h-full object-contain">
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-lg font-extrabold tracking-tight text-white">SIAKRE</span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#00A2E9]/20 text-[#38BDF8] border border-[#00A2E9]/35 uppercase tracking-wider">
                                Yayasan
                            </span>
                        </div>
                        <h2 class="text-xs sm:text-sm font-medium text-slate-300 mt-0.5 leading-snug">
                            Lembaga Pengembangan Anak Putra Harapan
                        </h2>
                    </div>
                </div>

                <!-- Heading -->
                <div class="space-y-2.5 pt-2">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white leading-tight tracking-tight">
                        Sistem Akreditasi &amp; Arsip Yayasan
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        Satu pintu akses resmi untuk Administrator Yayasan dan operator unit sekolah di lingkungan Putra Harapan.
                    </p>
                </div>

                <!-- Balanced Unit Scope Pills (Representing Entire Foundation, Not Any Single School) -->
                <div class="pt-5 border-t border-white/10">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400 mb-2.5">
                        Unit Pendidikan Naungan
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach (['TPA', 'PAUD', 'TK', 'SD', 'SMP', 'SMA'] as $unitCode)
                            <span class="px-2.5 py-1 rounded-lg bg-white/8 border border-white/15 text-xs font-semibold text-slate-200">
                                {{ $unitCode }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Footer Foundation Mark -->
            <div class="relative z-10 pt-6 mt-8 border-t border-white/10 flex items-center justify-between text-xs text-slate-400">
                <span>&copy; {{ date('Y') }} Yayasan Putra Harapan</span>
                <span class="inline-flex items-center gap-1.5 text-emerald-300 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Aktif
                </span>
            </div>
        </div>

        <!-- Right Form Panel (Clean White Surface) -->
        <div class="lg:col-span-7 bg-white p-8 sm:p-10 lg:p-12 flex flex-col justify-center">
            <div class="w-full max-w-md mx-auto">
                <div class="mb-7 space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                        Portal Terpadu Yayasan
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0B2545] tracking-tight leading-tight">
                        Masuk ke Portal
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500">
                        Gunakan email dan kata sandi akun Yayasan atau Sekolah Anda.
                    </p>
                </div>

                @if (session('status'))
                    <div class="mb-5 p-3.5 rounded-xl bg-[#EBF8FD] border border-[#B9E3F8] text-[#0B2545] text-xs font-semibold flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-[#00A2E9] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        <ul class="space-y-1">
                            @foreach ($errors->all() as $error)
                                <li class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-600 shrink-0"></span>
                                    <span>{{ $error }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-bold text-[#0B2545] mb-1.5">Alamat Email</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                                </svg>
                            </div>
                            <input id="email"
                                   name="email"
                                   type="email"
                                   value="{{ old('email') }}"
                                   required
                                   autofocus
                                   placeholder="nama@putraharapan.sch.id"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-[#E2DDD5] bg-[#FAF8F5]/50 focus:bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/15 transition">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold text-[#0B2545] mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                            <input id="password"
                                   name="password"
                                   :type="showPassword ? 'text' : 'password'"
                                   required
                                   placeholder="••••••••"
                                   class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-[#E2DDD5] bg-[#FAF8F5]/50 focus:bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/15 transition">
                            <button type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-[#0B2545] transition cursor-pointer"
                                    title="Tampilkan / Sembunyikan Kata Sandi">
                                <svg x-show="!showPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg x-show="showPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remember" class="w-4 h-4 rounded border-[#D8D2C7] text-[#00A2E9] focus:ring-[#00A2E9]">
                            <span class="text-xs text-slate-600">Ingat sesi saya</span>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full py-3 px-4 rounded-xl bg-[#0B2545] hover:bg-[#081D36] text-white font-bold text-sm shadow-sm transition duration-150 flex items-center justify-center gap-2 cursor-pointer">
                        <span>Masuk ke Sistem</span>
                        <svg class="w-4 h-4 text-[#00A2E9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-[#F1ECE5] flex items-center gap-2.5 text-xs text-slate-500">
                    <svg class="w-4 h-4 text-[#00A2E9] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>Pengelolaan akun Admin &amp; Operator Sekolah diatur melalui Administrator Yayasan.</span>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
