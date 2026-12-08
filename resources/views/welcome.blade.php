@php
    use App\Enums\Jenjang;

    $units = Jenjang::cases();
    $mdmEnabled = (bool) config('services.mdm.enabled');
    $shouldFocusLogin = $errors->any() || session()->has('status');

    $unitMeta = [];
    foreach ($units as $unit) {
        $scope = $unit->regulationScope();
        $theme = $unit->themeColors();
        $unitMeta[$unit->value] = [
            'key' => $unit->value,
            'code' => $unit->label(),
            'name' => $unit->displayUnitName(),
            'full_name' => $unit->fullName(),
            'scope_label' => $scope->label(),
            'scope_value' => $scope->value,
            'color' => $theme['primary'],
            'img' => asset('images/units/' . strtolower($unit->value) . '.jpg'),
            'description' => match ($unit) {
                Jenjang::Tpa => 'Ruang arsip bukti layanan pengasuhan dan persiapan akreditasi BAN-PDM lingkup PAUD.',
                Jenjang::Paud => 'Penyimpanan dokumen pembelajaran usia dini & simulasi penilaian BAN-PDM lingkup PAUD.',
                Jenjang::Tk => 'Penataan berkas administrasi TK dan simulasi skor akreditasi BAN-PDM lingkup PAUD.',
                Jenjang::Sd => 'Arsip terstruktur dokumen mutu SD & simulasi akreditasi BAN-PDM lingkup DASMEN.',
                Jenjang::Smp => 'Pengarsipan bukti sekolah SMP & proyeksi kesiapan akreditasi BAN-PDM DASMEN.',
                Jenjang::Sma => 'Pengelolaan dokumen pembuktian SMA & evaluasi skor akreditasi BAN-PDM DASMEN.',
            },
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>SIAKRE &mdash; Sistem Pengarsipan &amp; Persiapan Akreditasi Yayasan Putra Harapan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased font-sans text-[#051847] bg-[#F5F8FE] flex flex-col min-h-screen selection:bg-[#C9DCFE] selection:text-[#051847]"
      x-data="{
          mobileMenu: false,
          showPassword: false,
          previewTab: 'drive',
          previewAuto: true,
          unitsData: @js($unitMeta),
          activeUnitKey: 'tpa',
          workflowView: 'dual',
          activeStepHighlight: 1,
          get currentUnit() {
              return this.unitsData[this.activeUnitKey] || Object.values(this.unitsData)[0];
          },
          init() {
              const tabs = ['drive', 'saw', 'monitoring'];
              setInterval(() => {
                  if (this.previewAuto) {
                      const nextIndex = (tabs.indexOf(this.previewTab) + 1) % tabs.length;
                      this.previewTab = tabs[nextIndex];
                  }
              }, 5500);

              @if ($shouldFocusLogin)
                  this.$nextTick(() => {
                      const card = document.getElementById('login-card');
                      if (card) {
                          card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                      }
                      const email = document.getElementById('email');
                      if (email) {
                          setTimeout(() => email.focus({ preventScroll: true }), 350);
                      }
                  });
              @endif
          },
          focusLoginForm() {
              this.mobileMenu = false;
              const card = document.getElementById('login-card');
              if (card) {
                  card.scrollIntoView({ behavior: 'smooth', block: 'center' });
              }
              const email = document.getElementById('email');
              if (email) {
                  setTimeout(() => email.focus({ preventScroll: true }), 380);
              }
          }
      }">

    <!-- 1. Clean Institutional Header (Full-Width Bar, Crisp Links + Outlined Login Cue) -->
    <header class="sticky top-0 z-50 w-full bg-white/95 backdrop-blur-md border-b border-[#DCE5F6] select-none">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">

            <!-- Foundation Brand Identity -->
            <a href="#top" class="flex items-center gap-3 group shrink-0">
                <div class="w-10 h-10 rounded-xl bg-[#EEF4FF] p-1 border border-[#C9DCFE] flex items-center justify-center transition-transform duration-200 group-hover:scale-105">
                    <img src="{{ asset('images/logo-putra-harapan.png') }}"
                         alt="Logo Lembaga Pengembangan Anak Putra Harapan"
                         class="w-full h-full object-contain">
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-extrabold tracking-tight text-[#051847]">SIAKRE</span>
                        <span class="hidden sm:inline-flex px-2 py-0.5 rounded text-[10px] font-bold bg-[#051847] text-white uppercase tracking-wider">
                            Putra Harapan
                        </span>
                    </div>
                    <p class="text-[11px] font-medium text-slate-500 leading-none mt-0.5">
                        Lembaga Pengembangan Anak Putra Harapan
                    </p>
                </div>
            </a>

            <!-- Right Inline Navigation + Single Login Button -->
            <div class="flex items-center gap-6">
                <nav class="hidden md:flex items-center gap-6 text-xs font-bold text-slate-600" aria-label="Navigasi SIAKRE">
                    <a href="#isi-sistem" class="hover:text-[#2563EB] transition">Apa itu SIAKRE?</a>
                    <a href="#lembaga" class="hover:text-[#2563EB] transition">6 Lembaga</a>
                    <a href="#alur-kerja" class="hover:text-[#2563EB] transition">Alur Admin &amp; Operator</a>
                </nav>

                <button type="button"
                        @click="focusLoginForm()"
                        class="hidden sm:inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-[#1B4CB8] text-[#1B4CB8] hover:bg-[#1B4CB8] hover:text-white font-bold text-xs transition cursor-pointer">
                    <span>Masuk Akun</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>

                <button type="button"
                        @click="mobileMenu = !mobileMenu"
                        class="md:hidden p-2 rounded-xl border border-[#DCE5F6] text-[#051847] hover:bg-[#EEF4FF] cursor-pointer"
                        aria-label="Buka Navigasi Mobile">
                    <svg x-show="!mobileMenu" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg x-show="mobileMenu" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div x-show="mobileMenu"
             x-transition
             @click.outside="mobileMenu = false"
             class="md:hidden border-t border-[#DCE5F6] bg-white px-4 py-3 space-y-1.5 shadow-lg"
             style="display: none;">
            <button type="button" @click="focusLoginForm()" class="w-full text-left px-3 py-2 rounded-xl text-xs font-extrabold bg-[#EEF4FF] text-[#1B4CB8]">
                Masuk ke SIAKRE
            </button>
            <a href="#isi-sistem" @click="mobileMenu = false" class="block px-3 py-2 rounded-xl text-xs font-bold text-[#051847] hover:bg-[#EEF4FF]">
                Isi Sistem &amp; Fitur
            </a>
            <a href="#lembaga" @click="mobileMenu = false" class="block px-3 py-2 rounded-xl text-xs font-bold text-[#051847] hover:bg-[#EEF4FF]">
                Satuan Pendidikan (TPA&ndash;SMA)
            </a>
            <a href="#alur-kerja" @click="mobileMenu = false" class="block px-3 py-2 rounded-xl text-xs font-bold text-[#051847] hover:bg-[#EEF4FF]">
                Alur Admin &amp; Operator
            </a>
        </div>
    </header>

    <main id="top" class="flex-1">

        <!-- 2. ORIGINAL HERO BENTO SPLIT: Deep Cobalt Blueprint Left + Unified Login Card Right -->
        <section class="relative overflow-hidden adm-gradient-mesh text-white border-b border-[#0F327F]">
            <!-- Subtle Technical Grid Lines Overlay -->
            <div class="absolute inset-0 opacity-15 pointer-events-none"
                 style="background-image: linear-gradient(to right, rgba(201, 220, 254, 0.28) 1px, transparent 1px), linear-gradient(to bottom, rgba(201, 220, 254, 0.28) 1px, transparent 1px); background-size: 44px 44px;"></div>
            <!-- Soft Glowing Orbs -->
            <div class="absolute -left-24 top-10 w-80 h-80 rounded-full bg-[#6091F4]/25 blur-3xl animate-pulse-glow pointer-events-none"></div>
            <div class="absolute -right-16 bottom-0 w-96 h-96 rounded-full bg-[#00A2E9]/20 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 lg:py-16">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">

                    <!-- Left Narrative Column (7 Cols) -->
                    <div class="lg:col-span-7 space-y-6">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/12 border border-white/25 text-xs font-bold text-[#C9DCFE] backdrop-blur-xs">
                            <span class="w-2 h-2 rounded-full bg-[#38BDF8] animate-pulse"></span>
                            <span>Sistem Informasi Pengarsipan &amp; Persiapan Akreditasi</span>
                        </div>

                        <div class="space-y-4">
                            <h1 class="text-3xl sm:text-4xl lg:text-[2.75rem] font-extrabold tracking-tight leading-[1.14]">
                                Arsip Sekolah &amp; Kesiapan Akreditasi
                                <span class="text-[#8DB2FA] block mt-1">Yayasan Putra Harapan</span>
                            </h1>
                            <p class="text-sm sm:text-base text-slate-200 leading-relaxed max-w-2xl">
                                <strong>SIAKRE</strong> adalah portal internal yang digunakan untuk menyimpan arsip digital tiap satuan pendidikan sekaligus mempersiapkan penilaian akreditasi <strong>BAN-PDM</strong> (metode <em>Simple Additive Weighting</em> / SAW) dari jenjang <strong>TPA hingga SMA</strong>.
                            </p>
                        </div>

                        <!-- 3 Glassmorphic Summary Chips -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                            <div class="p-4 rounded-2xl bg-white/10 border border-white/20 backdrop-blur-md space-y-1.5 hover:bg-white/15 transition">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#8DB2FA]">Pengarsipan</span>
                                <p class="text-sm font-extrabold text-white">Drive Terpisah</p>
                                <p class="text-[11px] text-slate-200/90 leading-snug">Ruang arsip khusus tiap sekolah (TPA&ndash;SMA), dipantau Admin secara <em>read-only</em>.</p>
                            </div>

                            <div class="p-4 rounded-2xl bg-white/10 border border-white/20 backdrop-blur-md space-y-1.5 hover:bg-white/15 transition">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#8DB2FA]">Evaluasi BAN-PDM</span>
                                <p class="text-sm font-extrabold text-white">Simulasi SAW</p>
                                <p class="text-[11px] text-slate-200/90 leading-snug">Pedoman PAUD &amp; DASMEN dengan bobot kriteria dan proyeksi nilai otomatis.</p>
                            </div>

                            <div class="p-4 rounded-2xl bg-white/10 border border-white/20 backdrop-blur-md space-y-1.5 hover:bg-white/15 transition">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#8DB2FA]">Kolaborasi</span>
                                <p class="text-sm font-extrabold text-white">Admin &amp; Operator</p>
                                <p class="text-[11px] text-slate-200/90 leading-snug">Verifikasi bukti, catatan revisi, undangan akun, hingga fitur <em>Ganti PJ</em>.</p>
                            </div>
                        </div>

                        <!-- Quick Guide Links -->
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a href="#isi-sistem"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-[#051847] hover:bg-[#EEF4FF] font-extrabold text-xs sm:text-sm shadow-md transition hover:-translate-y-0.5">
                                <span>Jelajahi Isi Sistem</span>
                                <span>&darr;</span>
                            </a>
                            <a href="#alur-kerja"
                               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/12 hover:bg-white/20 border border-white/25 text-white font-bold text-xs sm:text-sm transition">
                                <span>Lihat Alur Admin &amp; Operator</span>
                            </a>
                        </div>
                    </div>

                    <!-- Right Single Unified Login Card (5 Cols - NO Duplicate Role Tabs!) -->
                    <div id="login-card" class="lg:col-span-5">
                        <div class="bg-white text-[#051847] rounded-3xl p-6 sm:p-8 shadow-2xl shadow-[#01051A]/35 border border-[#C9DCFE]">
                            <div class="flex items-start justify-between gap-3 pb-5 border-b border-[#EEF4FF]">
                                <div class="space-y-1">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE] uppercase tracking-wider">
                                        Akses Portal
                                    </span>
                                    <h2 class="text-xl sm:text-2xl font-extrabold text-[#051847] tracking-tight">
                                        Masuk ke SIAKRE
                                    </h2>
                                    <p class="text-xs text-slate-500">
                                        Satu formulir untuk Administrator Yayasan &amp; Operator Sekolah (TPA&ndash;SMA).
                                    </p>
                                </div>
                                <div class="w-11 h-11 rounded-2xl bg-[#EEF4FF] p-1.5 border border-[#C9DCFE] shrink-0 flex items-center justify-center">
                                    <img src="{{ asset('images/logo-putra-harapan.png') }}"
                                         alt="Logo Yayasan"
                                         class="w-full h-full object-contain">
                                </div>
                            </div>

                            @if (session('status'))
                                <div class="mt-4 p-3 rounded-xl bg-[#EEF4FF] border border-[#C9DCFE] text-[#051847] text-xs font-semibold flex items-center gap-2">
                                    <svg class="w-4 h-4 text-[#2563EB] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ session('status') }}</span>
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="mt-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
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

                            <form method="POST" action="{{ route('login.submit') }}" class="mt-5 space-y-4">
                                @csrf

                                <div>
                                    <label for="email" class="block text-xs font-bold text-[#051847] mb-1.5">
                                        {{ $mdmEnabled ? 'Email atau Username Yayasan' : 'Alamat Email' }}
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                                            </svg>
                                        </div>
                                        <input id="email"
                                               name="email"
                                               type="{{ $mdmEnabled ? 'text' : 'email' }}"
                                               value="{{ old('email') }}"
                                               required
                                               placeholder="{{ $mdmEnabled ? 'admin@yayasan.ac.id atau username' : 'nama@putraharapan.sch.id' }}"
                                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-[#DCE5F6] bg-[#F5F8FE]/70 focus:bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/15 transition">
                                    </div>
                                </div>

                                <div>
                                    <label for="password" class="block text-xs font-bold text-[#051847] mb-1.5">
                                        Kata Sandi
                                    </label>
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
                                               placeholder="Masukkan kata sandi"
                                               class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-[#DCE5F6] bg-[#F5F8FE]/70 focus:bg-white text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/15 transition">
                                        <button type="button"
                                                @click="showPassword = !showPassword"
                                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-[#051847] transition cursor-pointer"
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

                                <div class="flex items-center justify-between text-xs">
                                    <label class="inline-flex items-center gap-2 cursor-pointer text-slate-600">
                                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-[#B2CCFD] text-[#2563EB] focus:ring-[#2563EB]">
                                        <span>Ingat sesi saya</span>
                                    </label>
                                    <span class="text-[11px] font-semibold text-[#1B4CB8]">
                                        Otomatis sesuai peran akun
                                    </span>
                                </div>

                                <button type="submit"
                                        class="btn-sheen w-full py-3 px-4 rounded-xl bg-gradient-to-r from-[#051847] via-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-extrabold text-sm shadow-md shadow-[#2563EB]/25 transition duration-150 flex items-center justify-center gap-2 cursor-pointer">
                                    <span>Masuk ke Portal</span>
                                    <svg class="w-4 h-4 text-[#C9DCFE]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </button>
                            </form>

                            @if (config('services.mdm.sso_login_url'))
                                <div class="mt-3">
                                    <a href="{{ route('sso.login') }}"
                                       class="w-full py-2.5 px-4 rounded-xl border border-[#C9DCFE] bg-[#EEF4FF]/70 hover:bg-[#EEF4FF] text-[#051847] font-bold text-xs transition flex items-center justify-center gap-2">
                                        <span>Masuk melalui SSO Portal Yayasan</span>
                                        <span>&rarr;</span>
                                    </a>
                                </div>
                            @endif

                            <div class="mt-5 pt-4 border-t border-[#EEF4FF] text-[11px] text-slate-500 leading-relaxed">
                                {{ $mdmEnabled ? 'Akun pengguna tersinkronisasi dengan Master Data Yayasan Putra Harapan atau menggunakan kata sandi aktivasi undangan operator.' : 'Pengelolaan akun Admin & Operator Sekolah diatur melalui Administrator Yayasan Putra Harapan.' }}
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- 3. ASYMMETRIC BENTO GRID: "Apa Saja di Dalam SIAKRE?" (#isi-sistem) -->
        <section id="isi-sistem" class="py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div class="space-y-2 max-w-2xl">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                            Modul di Dalam SIAKRE
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#051847] tracking-tight">
                            Satu Ruang Kerja untuk Arsip &amp; Simulasi Akreditasi
                        </h2>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-md">
                        Pilih tab modul di bawah untuk meninjau fungsi masing-masing bagian sistem sebelum Anda login.
                    </p>
                </div>

                <!-- Bento Row 1: Interactive Module Preview (7 cols) + Dual Capability Stack (5 cols) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch"
                     @mouseenter="previewAuto = false"
                     @mouseleave="previewAuto = true">

                    <!-- Left Interactive Explorer Card (7 cols) -->
                    <div class="lg:col-span-7 modern-card p-5 sm:p-7 flex flex-col justify-between space-y-5 bg-white">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="segmented-track">
                                <button type="button"
                                        @click="previewTab = 'drive'; previewAuto = false"
                                        class="segmented-item"
                                        :class="previewTab === 'drive' ? 'active' : ''">
                                    1. Drive Sekolah
                                </button>
                                <button type="button"
                                        @click="previewTab = 'saw'; previewAuto = false"
                                        class="segmented-item"
                                        :class="previewTab === 'saw' ? 'active' : ''">
                                    2. Simulasi SAW
                                </button>
                                <button type="button"
                                        @click="previewTab = 'monitoring'; previewAuto = false"
                                        class="segmented-item"
                                        :class="previewTab === 'monitoring' ? 'active' : ''">
                                    3. Monitoring &amp; Ganti PJ
                                </button>
                            </div>
                            <span class="text-[11px] font-bold text-[#2563EB]" x-text="previewAuto ? 'Otomatis berganti' : 'Mode pratinjau manual'"></span>
                        </div>

                        <!-- Live Tab Panel 1: Drive Sekolah -->
                        <div x-show="previewTab === 'drive'"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="rounded-2xl bg-[#F5F8FE] border border-[#DCE5F6] p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-base sm:text-lg font-extrabold text-[#051847]">Drive Sekolah Terpisah per Unit</h3>
                                    <p class="text-xs text-slate-600 mt-0.5">Arsip internal TPA sampai SMA tersimpan terisolasi di ruang masing-masing.</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                                    Admin: Read-Only
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                <div class="p-3.5 rounded-xl bg-white border border-[#DCE5F6] space-y-1">
                                    <p class="font-extrabold text-[#051847]">Folder Terstruktur</p>
                                    <p class="text-[11px] text-slate-500">Operator membuat folder kurikulum, sarpras, GTK, dan administrasi sekolah.</p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-white border border-[#DCE5F6] space-y-1">
                                    <p class="font-extrabold text-[#051847]">Pratinjau Instan</p>
                                    <p class="text-[11px] text-slate-500">Dokumen PDF, gambar, maupun berkas Office dapat dicek langsung di browser.</p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-white border border-[#DCE5F6] space-y-1">
                                    <p class="font-extrabold text-[#051847]">Pakai Ulang di Simulasi</p>
                                    <p class="text-[11px] text-slate-500">File yang sudah di Drive tinggal ditautkan ke komponen akreditasi.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Live Tab Panel 2: Simulasi SAW -->
                        <div x-show="previewTab === 'saw'"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="rounded-2xl bg-[#F5F8FE] border border-[#DCE5F6] p-5 space-y-4"
                             style="display: none;">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-base sm:text-lg font-extrabold text-[#051847]">Pedoman BAN-PDM &amp; Simulasi SAW</h3>
                                    <p class="text-xs text-slate-600 mt-0.5">Mendukung lingkup PAUD dan DASMEN lengkap dengan pembobotan kriteria.</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#051847] text-white">
                                    Skor &amp; Predikat A&ndash;TT
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                <div class="p-3.5 rounded-xl bg-white border border-[#DCE5F6] space-y-1">
                                    <p class="font-extrabold text-[#1B4CB8]">Aturan Resmi Aktif</p>
                                    <p class="text-[11px] text-slate-500">Admin mengunggah PDF atau mengisi komponen, bobot SAW, &amp; butir kriteria.</p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-white border border-[#DCE5F6] space-y-1">
                                    <p class="font-extrabold text-[#1B4CB8]">Upload &amp; Nilai 1&ndash;4</p>
                                    <p class="text-[11px] text-slate-500">Operator menautkan bukti dan mengisi rating 1 (Kurang) hingga 4 (Sangat Baik).</p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-[#051847] text-white space-y-1">
                                    <p class="font-extrabold text-[#8DB2FA]">Kalkulasi SAW Otomatis</p>
                                    <p class="text-[11px] text-slate-200">Proyeksi nilai preferensi (V<sub>i</sub>) dan riwayat simulasi tersimpan rapi.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Live Tab Panel 3: Monitoring & Ganti PJ -->
                        <div x-show="previewTab === 'monitoring'"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="rounded-2xl bg-[#F5F8FE] border border-[#DCE5F6] p-5 space-y-4"
                             style="display: none;">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-base sm:text-lg font-extrabold text-[#051847]">Monitoring Dokumen, Revisi &amp; Ganti PJ</h3>
                                    <p class="text-xs text-slate-600 mt-0.5">Pengawasan terpusat oleh Yayasan tanpa mengganggu arsip berjalan sekolah.</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    Notifikasi Terintegrasi
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                <div class="p-3.5 rounded-xl bg-white border border-[#DCE5F6] space-y-1">
                                    <p class="font-extrabold text-[#051847]">Validasi Berkas</p>
                                    <p class="text-[11px] text-slate-500">Admin memberi status <em>Valid</em> atau <em>Perlu Revisi</em> berikut catatan per dokumen.</p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-white border border-[#DCE5F6] space-y-1">
                                    <p class="font-extrabold text-[#051847]">Perbaikan In-Place</p>
                                    <p class="text-[11px] text-slate-500">Operator langsung memperbarui berkas revisi di riwayat tanpa ulang dari awal.</p>
                                </div>
                                <div class="p-3.5 rounded-xl bg-white border border-[#DCE5F6] space-y-1">
                                    <p class="font-extrabold text-[#051847]">Multi-Operator &amp; Ganti PJ</p>
                                    <p class="text-[11px] text-slate-500">Serah terima penanggung jawab unit tetap menjaga seluruh arsip utuh.</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs pt-1">
                            <span class="text-slate-500">Seluruh modul tersedia sesuai hak akses setelah login.</span>
                            <button type="button" @click="focusLoginForm()" class="font-extrabold text-[#1B4CB8] hover:text-[#2563EB] cursor-pointer">
                                Masuk Sekarang &uarr;
                            </button>
                        </div>
                    </div>

                    <!-- Right Stacked Feature Highlights (5 cols) -->
                    <div class="lg:col-span-5 flex flex-col gap-5 justify-between">
                        <div class="modern-card p-5 sm:p-6 flex items-start gap-4 bg-white flex-1">
                            <div class="w-11 h-11 rounded-2xl bg-[#EEF4FF] border border-[#C9DCFE] text-[#1B4CB8] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <h3 class="text-base font-extrabold text-[#051847]">Arsip Digital Terpisah</h3>
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    Setiap lembaga dari TPA sampai SMA memiliki ruang penyimpanan sendiri sehingga dokumen bukti akreditasi tidak tertukar antar unit.
                                </p>
                            </div>
                        </div>

                        <div class="modern-card p-5 sm:p-6 flex items-start gap-4 bg-white flex-1">
                            <div class="w-11 h-11 rounded-2xl bg-[#051847] text-white flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <h3 class="text-base font-extrabold text-[#051847]">Simulasi &amp; Riwayat Prediksi</h3>
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    Menghitung kesiapan sekolah menggunakan metode <strong>Simple Additive Weighting (SAW)</strong> berdasarkan pedoman BAN-PDM aktif yang disahkan Admin.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. INTERACTIVE 6-UNIT EXPLORER (#lembaga - Split Selector + Dynamic Spotlight) -->
        <section id="lembaga" class="py-12 sm:py-16 bg-white border-y border-[#DCE5F6]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                <div class="space-y-2 max-w-2xl">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                        6 Satuan Pendidikan Naungan
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-[#051847] tracking-tight">
                        Lembaga Putra Harapan &amp; Lingkup BAN-PDM
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Klik salah satu satuan pendidikan di bawah ini untuk melihat pengelompokan pedoman BAN-PDM dan peran arsipnya.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Left: Interactive 6-Unit Selector Grouped by PAUD (Left) & DASMEN (Right) (7 cols) -->
                    <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ([
                            ['scope' => \App\Enums\RegulationScope::Paud, 'title' => 'Lingkup PAUD'],
                            ['scope' => \App\Enums\RegulationScope::Dasmen, 'title' => 'Lingkup DASMEN'],
                        ] as $group)
                            <div class="space-y-3">
                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1B4CB8] px-1">
                                    {{ $group['title'] }}
                                </p>
                                @foreach (array_filter($units, static fn ($u): bool => $u->regulationScope() === $group['scope']) as $unit)
                                    @php
                                        $scope = $unit->regulationScope();
                                        $theme = $unit->themeColors();
                                        $unitImg = asset('images/units/' . strtolower($unit->value) . '.jpg');
                                    @endphp
                                    <button type="button"
                                            @click="activeUnitKey = '{{ $unit->value }}'"
                                            class="w-full text-left p-4 rounded-2xl border transition-all duration-200 flex items-center justify-between gap-3 cursor-pointer"
                                            :class="activeUnitKey === '{{ $unit->value }}'
                                                ? 'bg-[#EEF4FF] border-[#2563EB] ring-2 ring-[#2563EB]/25 shadow-sm'
                                                : 'bg-[#F5F8FE]/55 border-[#DCE5F6] hover:bg-white hover:border-[#B2CCFD]'">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-11 h-11 rounded-xl bg-white p-1 border border-[#DCE5F6] shrink-0 flex items-center justify-center">
                                                <img src="{{ $unitImg }}"
                                                     alt="Logo {{ $unit->displayUnitName() }}"
                                                     class="w-full h-full object-contain rounded-lg">
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-bold border {{ $unit->badgeClasses() }}">
                                                        {{ $unit->label() }}
                                                    </span>
                                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-bold border {{ $scope->badgeClasses() }}">
                                                        {{ $scope->label() }}
                                                    </span>
                                                </div>
                                                <p class="text-sm font-extrabold text-[#051847] truncate mt-1">
                                                    {{ $unit->displayUnitName() }}
                                                </p>
                                            </div>
                                        </div>
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $theme['primary'] }};"></span>
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    <!-- Right: Dynamic Unit Spotlight Card (5 cols) -->
                    <div class="lg:col-span-5 modern-card p-6 sm:p-7 bg-[#F5F8FE] border-[#C9DCFE] space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-white text-[#1B4CB8] border border-[#C9DCFE]">
                                Detail Lembaga Terpilih
                            </span>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold text-white"
                                  :style="'background-color: ' + currentUnit.color"
                                  x-text="'Lingkup ' + currentUnit.scope_label">
                            </span>
                        </div>

                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 rounded-2xl bg-white p-1.5 border border-[#DCE5F6] shadow-2xs shrink-0 flex items-center justify-center">
                                <img :src="currentUnit.img" :alt="currentUnit.name" class="w-full h-full object-contain rounded-xl">
                            </div>
                            <div>
                                <h3 class="text-xl font-extrabold text-[#051847]" x-text="currentUnit.name"></h3>
                                <p class="text-xs font-semibold text-[#1B4CB8]" x-text="currentUnit.full_name"></p>
                            </div>
                        </div>

                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed bg-white rounded-2xl p-4 border border-[#DCE5F6]"
                           x-text="currentUnit.description">
                        </p>

                        <div class="flex items-center justify-between text-xs pt-1">
                            <span class="text-slate-500">Drive &amp; riwayat simulasi terpisah per unit.</span>
                            <button type="button" @click="focusLoginForm()" class="font-extrabold text-[#1B4CB8] hover:text-[#2563EB] cursor-pointer">
                                Login Akun &uarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. ALUR PENYELESAIAN ADMIN & OPERATOR (Side-by-Side Connected Vertical Steppers) -->
        <section id="alur-kerja" class="py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                    <div class="space-y-2 max-w-2xl">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                            Panduan Alur Penyelesaian
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#051847] tracking-tight">
                            Alur Kerja Administrator &amp; Operator Sekolah
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Kedua peran bekerja berurutan secara transparan: Administrator mengatur pedoman &amp; memverifikasi bukti, sementara Operator menyiapkan arsip sekolah &amp; menjalankan simulasi SAW.
                        </p>
                    </div>

                    <div class="segmented-track self-start lg:self-auto">
                        <button type="button"
                                @click="workflowView = 'dual'"
                                class="segmented-item"
                                :class="workflowView === 'dual' ? 'active' : ''">
                            Berdampingan
                        </button>
                        <button type="button"
                                @click="workflowView = 'operator'"
                                class="segmented-item"
                                :class="workflowView === 'operator' ? 'active' : ''">
                            Hanya Operator
                        </button>
                        <button type="button"
                                @click="workflowView = 'admin'"
                                class="segmented-item"
                                :class="workflowView === 'admin' ? 'active' : ''">
                            Hanya Admin
                        </button>
                    </div>
                </div>

                <!-- Dual Connected Vertical Stepper Grid -->
                <div class="grid grid-cols-1 gap-6"
                     :class="workflowView === 'dual' ? 'lg:grid-cols-2' : 'lg:grid-cols-1 max-w-3xl mx-auto'">

                    <!-- Column 1: Alur Administrator Yayasan -->
                    <div x-show="workflowView === 'dual' || workflowView === 'admin'"
                         x-transition
                         class="modern-card overflow-hidden bg-white">
                        <div class="px-6 py-4 bg-[#051847] text-white flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#8DB2FA]">Peran Pusat</p>
                                <h3 class="text-base sm:text-lg font-extrabold">Alur Administrator Yayasan</h3>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-white/15 text-[11px] font-bold text-[#C9DCFE]">
                                4 Langkah
                            </span>
                        </div>

                        <div class="p-6 space-y-5">
                            @foreach ([
                                ['step' => 1, 'title' => 'Kelola Operator & Ganti PJ', 'desc' => 'Sinkronkan 6 lembaga & data pegawai dari Master Data Yayasan, kirim tautan undangan aktivasi operator, atau lakukan Ganti PJ saat pergantian penanggung jawab.'],
                                ['step' => 2, 'title' => 'Susun & Sahkan Pedoman BAN-PDM', 'desc' => 'Unggah dokumen aturan penilaian (ekstraksi otomatis PDF) atau input manual komponen, bobot SAW, dan pertanyaan rating 1–4 untuk PAUD & DASMEN, lalu sahkan.'],
                                ['step' => 3, 'title' => 'Pantau Drive Sekolah & Cek Bukti', 'desc' => 'Pantau arsip unit via Drive Sekolah (Read-Only) serta verifikasi berkas simulasi operator untuk diberi status Valid atau Perlu Revisi beserta catatan.'],
                                ['step' => 4, 'title' => 'Evaluasi Kesiapan Akreditasi Yayasan', 'desc' => 'Pantau rekapitulasi skor prediksi SAW, kelengkapan berkas valid, dan kesiapan akreditasi seluruh unit (TPA sampai SMA) di Dashboard Utama.'],
                            ] as $item)
                                <div @click="activeStepHighlight = {{ $item['step'] }}"
                                     class="relative pl-10 pb-2 border-l-2 transition cursor-pointer"
                                     :class="activeStepHighlight === {{ $item['step'] }} ? 'border-[#2563EB]' : 'border-[#DCE5F6]'">
                                    <span class="absolute -left-[15px] top-0 w-7 h-7 rounded-full text-xs font-extrabold flex items-center justify-center transition shadow-2xs"
                                          :class="activeStepHighlight === {{ $item['step'] }} ? 'bg-[#051847] text-white' : 'bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]'">
                                        {{ $item['step'] }}
                                    </span>
                                    <h4 class="text-sm font-extrabold text-[#051847]">{{ $item['title'] }}</h4>
                                    <p class="text-xs text-slate-600 leading-relaxed mt-1">{{ $item['desc'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Column 2: Alur Operator Sekolah -->
                    <div x-show="workflowView === 'dual' || workflowView === 'operator'"
                         x-transition
                         class="modern-card overflow-hidden bg-white">
                        <div class="px-6 py-4 bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] text-white flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#C9DCFE]">Peran Lembaga (TPA&ndash;SMA)</p>
                                <h3 class="text-base sm:text-lg font-extrabold">Alur Operator Sekolah</h3>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-white/20 text-[11px] font-bold text-white">
                                4 Langkah
                            </span>
                        </div>

                        <div class="p-6 space-y-5">
                            @foreach ([
                                ['step' => 1, 'title' => 'Masuk atau Aktivasi Tautan Undangan', 'desc' => 'Login menggunakan akun terdaftar atau klaim tautan undangan operator dari Admin Yayasan. Tampilan sistem otomatis menyesuaikan unit sekolah Anda.'],
                                ['step' => 2, 'title' => 'Arsipkan Dokumen di Drive Sekolah', 'desc' => 'Buat folder terstruktur dan unggah dokumen bukti sekolah pada ruang penyimpanan khusus unit agar arsip aman dan mudah ditautkan.'],
                                ['step' => 3, 'title' => 'Jalankan Simulasi Prediksi BAN-PDM', 'desc' => 'Buat sesi simulasi baru sesuai pedoman aktif (PAUD/DASMEN), lampirkan berkas atau pilih dari Drive tiap komponen, lalu isi pertanyaan nilai 1–4.'],
                                ['step' => 4, 'title' => 'Cek Skor SAW & Perbaiki Revisi Admin', 'desc' => 'Lihat hasil nilai preferensi SAW dan predikat akreditasi. Jika ada catatan Perlu Revisi dari Admin, perbaiki dokumen langsung di Riwayat & Hasil.'],
                            ] as $item)
                                <div @click="activeStepHighlight = {{ $item['step'] }}"
                                     class="relative pl-10 pb-2 border-l-2 transition cursor-pointer"
                                     :class="activeStepHighlight === {{ $item['step'] }} ? 'border-[#2563EB]' : 'border-[#DCE5F6]'">
                                    <span class="absolute -left-[15px] top-0 w-7 h-7 rounded-full text-xs font-extrabold flex items-center justify-center transition shadow-2xs"
                                          :class="activeStepHighlight === {{ $item['step'] }} ? 'bg-[#2563EB] text-white' : 'bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]'">
                                        {{ $item['step'] }}
                                    </span>
                                    <h4 class="text-sm font-extrabold text-[#051847]">{{ $item['title'] }}</h4>
                                    <p class="text-xs text-slate-600 leading-relaxed mt-1">{{ $item['desc'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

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

    <!-- 6. COMPACT INSTITUTIONAL FOOTER -->
    <footer class="bg-[#051847] text-slate-300 border-t border-[#0F327F]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-9">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-6 border-b border-white/10">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-white p-1 shrink-0 flex items-center justify-center">
                        <img src="{{ asset('images/logo-putra-harapan.png') }}"
                             alt="Logo Yayasan Putra Harapan"
                             class="w-full h-full object-contain">
                    </div>
                    <div>
                        <p class="text-sm sm:text-base font-extrabold text-white tracking-tight">SIAKRE &mdash; Yayasan Putra Harapan</p>
                        <p class="text-xs text-[#C9DCFE]">Sistem Pengarsipan Dokumen &amp; Persiapan Akreditasi BAN-PDM (TPA, PAUD, TK, SD, SMP, SMA)</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button"
                            @click="focusLoginForm()"
                            class="px-5 py-2.5 rounded-xl bg-white hover:bg-[#EEF4FF] text-[#051847] font-extrabold text-xs transition cursor-pointer">
                        Masuk ke Portal &uarr;
                    </button>
                </div>
            </div>

            <div class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-400">
                <p>&copy; {{ date('Y') }} Lembaga Pengembangan Anak Yayasan Putra Harapan.</p>
                <p>Metode Evaluasi: Simple Additive Weighting (SAW) &bull; Lingkup PAUD &amp; DASMEN BAN-PDM</p>
            </div>
        </div>
    </footer>

</body>
</html>
