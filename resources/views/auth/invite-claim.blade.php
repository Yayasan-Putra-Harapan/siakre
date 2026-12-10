<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Aktivasi Akun Operator - SIAKRE Yayasan Putra Harapan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF8F5] flex items-center justify-center p-4 sm:p-8 lg:p-10 font-sans antialiased text-slate-800 selection:bg-[#EBF8FD] selection:text-[#0B2545]"
      x-data="{ showPassword: false, showConfirm: false }">

    @php
        $operator = $invitation->user;
        $unit = $invitation->schoolUnit;
        $invitedBy = $invitation->invitedBy;
    @endphp

    <div class="w-full max-w-4xl editorial-hero border border-[#E8E4DC] shadow-xl shadow-[#0B2545]/8 grid grid-cols-1 lg:grid-cols-12">

        <!-- Left Foundation Info Card -->
        <div class="lg:col-span-5 hero-dark-side p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-[#00A2E9]/14 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 space-y-6">
                <div class="flex items-center gap-3.5">
                    <div class="w-14 h-14 rounded-2xl bg-white p-1.5 shadow-md border border-white/20 shrink-0 flex items-center justify-center">
                        <img src="{{ asset('images/logo-putra-harapan.png') }}"
                             alt="Logo Yayasan Putra Harapan"
                             class="w-full h-full object-contain">
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-lg font-extrabold tracking-tight text-white">SIAKRE</span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#00A2E9]/20 text-[#38BDF8] border border-[#00A2E9]/35 uppercase tracking-wider">
                                Undangan Resmi
                            </span>
                        </div>
                        <p class="text-xs text-slate-300 mt-0.5 leading-snug">Sistem Akreditasi Internal</p>
                    </div>
                </div>

                <div class="space-y-2.5 pt-2">
                    <h1 class="text-2xl font-extrabold text-white leading-tight tracking-tight">
                        Aktivasi Akses Operator Unit
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        Administrator Yayasan menugaskan Anda untuk membantu pengelolaan bukti fisik akreditasi BAN-PDM unit sekolah ini.
                    </p>
                </div>

                <div class="p-4 rounded-xl bg-white/8 border border-white/15 space-y-2 text-xs text-slate-200">
                    <div>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 block">Satuan Pendidikan</span>
                        <span class="font-bold text-white text-sm">
                            {{ $unit?->displayCode() ? $unit->displayCode().' • ' : '' }}{{ $unit?->displayName() }}
                        </span>
                    </div>
                    @if ($unit?->npsn)
                        <div>
                            <span class="text-[10px] uppercase tracking-wider text-slate-400 block">NPSN</span>
                            <span class="font-mono">{{ $unit->npsn }}</span>
                        </div>
                    @endif
                    @if ($invitedBy)
                        <div>
                            <span class="text-[10px] uppercase tracking-wider text-slate-400 block">Diundang Oleh</span>
                            <span>{{ $invitedBy->name }}</span>
                        </div>
                    @endif
                    <div>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 block">Berlaku Hingga</span>
                        <span>{{ $invitation->expires_at->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>
                </div>
            </div>

            <div class="relative z-10 pt-6 mt-8 border-t border-white/10 text-xs text-slate-400">
                <span>Tautan ini hanya berlaku untuk 1 kali aktivasi akun pribadi Anda.</span>
            </div>
        </div>

        <!-- Right Activation Form -->
        <div class="lg:col-span-7 bg-white p-8 sm:p-10 flex flex-col justify-center">
            <div class="w-full max-w-md mx-auto">
                <div class="mb-6 space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                        Langkah Terakhir Aktivasi
                    </span>
                    <h2 class="text-2xl font-extrabold text-[#0B2545] tracking-tight leading-tight">
                        Buat Kata Sandi Pribadi Anda
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500">
                        Kata sandi ini dibuat dan hanya diketahui oleh Anda sendiri untuk login SIAKRE berikutnya.
                    </p>
                </div>

                @if ($currentUser && $currentUser->id !== $operator->id)
                    <div class="mb-5 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs leading-relaxed">
                        Saat ini browser Anda sedang login sebagai <strong>{{ $currentUser->name }}</strong>. Setelah menekan tombol aktivasi, sesi browser akan otomatis beralih ke akun <strong>{{ $operator->name }}</strong>.
                    </div>
                @endif

                <div class="mb-5 p-3.5 rounded-xl bg-[#FAF8F5] border border-[#E8E4DC] space-y-1 text-xs">
                    <p class="font-bold text-[#0B2545] text-sm">{{ $operator->name }}</p>
                    <p class="text-slate-600">
                        Email Login: <span class="font-mono font-semibold text-[#0B2545]">{{ $operator->email }}</span>
                    </p>
                    @if ($operator->username)
                        <p class="text-slate-600">
                            Username / NIP Login: <span class="font-mono font-semibold text-[#0B2545]">{{ $operator->username }}</span>
                        </p>
                    @endif
                </div>

                @if ($errors->any())
                    <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        <ul class="space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>&bull; {{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('operator.invite.claim', ['token' => $token]) }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="password" class="block text-xs font-bold text-[#0B2545] mb-1.5">Kata Sandi Baru *</label>
                        <div class="relative">
                            <input id="password"
                                   name="password"
                                   :type="showPassword ? 'text' : 'password'"
                                   required
                                   autofocus
                                   placeholder="Minimal 8 karakter"
                                   class="w-full px-4 py-2.5 pr-10 rounded-xl border border-[#E2DDD5] bg-[#FAF8F5]/50 focus:bg-white text-sm text-slate-900 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/15 transition">
                            <button type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-[#0B2545] cursor-pointer">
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

                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-[#0B2545] mb-1.5">Konfirmasi Kata Sandi *</label>
                        <div class="relative">
                            <input id="password_confirmation"
                                   name="password_confirmation"
                                   :type="showConfirm ? 'text' : 'password'"
                                   required
                                   placeholder="Ketik ulang kata sandi"
                                   class="w-full px-4 py-2.5 pr-10 rounded-xl border border-[#E2DDD5] bg-[#FAF8F5]/50 focus:bg-white text-sm text-slate-900 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/15 transition">
                            <button type="button"
                                    @click="showConfirm = !showConfirm"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-[#0B2545] cursor-pointer">
                                <svg x-show="!showConfirm" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg x-show="showConfirm" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full py-3 px-4 rounded-xl bg-[#0B2545] hover:bg-[#081D36] text-white font-bold text-sm shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                        <span>Aktifkan Akun &amp; Masuk Dashboard</span>
                        <svg class="w-4 h-4 text-[#00A2E9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </form>

                <div class="mt-5 pt-4 border-t border-[#F1ECE5] text-center">
                    <a href="{{ route('login') }}" class="text-xs font-semibold text-[#00A2E9] hover:underline">
                        Sudah pernah mengaktifkan akun? Masuk di sini &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
