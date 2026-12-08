@extends('layouts.admin')

@section('title', 'Profil Saya - Administrator Yayasan')
@section('page_title', 'Profil Saya')

@php
    $initial = strtoupper(substr($admin->name ?? 'A', 0, 1));
@endphp

@section('content')
<div class="space-y-6">
    <x-admin.page-header
        title="Profil Saya"
        subtitle="Kelola informasi akun Administrator Yayasan Putra Harapan serta pembaruan kata sandi keamanan portal."
        :backUrl="route('admin.dashboard')"
        backLabel="Kembali ke Dashboard"
        badge="Administrator Yayasan" />

    <!-- Ringkasan Identitas Akun -->
    <section class="modern-card p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#0F327F] to-[#2563EB] text-white font-extrabold text-2xl flex items-center justify-center shadow-lg shadow-[#2563EB]/25 shrink-0">
                {{ $initial }}
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg sm:text-xl font-extrabold text-[#051847] tracking-tight truncate">
                        {{ $admin->name }}
                    </h2>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#2563EB]"></span>
                        Akun Aktif
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 truncate mt-0.5">{{ $admin->email }}</p>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-2 text-[11px] text-slate-500">
                    <span>Peran: <strong class="text-[#051847]">Administrator Yayasan Putra Harapan</strong></span>
                    @if ($admin->phone)
                        <span>Kontak: <strong class="text-[#051847]">{{ $admin->phone }}</strong></span>
                    @endif
                    <span>
                        Login Terakhir:
                        <strong class="text-[#051847]">
                            {{ $admin->last_login_at ? $admin->last_login_at->translatedFormat('d M Y, H:i') : 'Sesi Aktif' }}
                        </strong>
                    </span>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
            @csrf
            <button type="submit"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-rose-200 bg-rose-50/70 hover:bg-rose-100 text-rose-700 font-bold text-xs transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span>Keluar / Logout</span>
            </button>
        </form>
    </section>

    <!-- Form Grid: MDM Managed Read-Only vs Local Fallback Edit -->
    @if ($isMasterManaged ?? false)
        <section class="modern-card p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#EDF2FC]">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#EEF4FF] border border-[#C9DCFE] text-[#2563EB] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-[#051847] tracking-tight">Akun Terkelola Master Data Yayasan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Identitas pengguna, alamat email, dan kata sandi dikelola terpusat oleh sistem Master Data Yayasan Putra Harapan.</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE] shrink-0">
                    Read-Only &bull; Sinkron MDM
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6]">
                    <span class="text-[11px] font-semibold text-slate-500 block">Nama Lengkap</span>
                    <p class="text-sm font-bold text-[#051847] mt-1">{{ $admin->name }}</p>
                </div>
                <div class="p-4 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6]">
                    <span class="text-[11px] font-semibold text-slate-500 block">Username</span>
                    <p class="text-sm font-bold text-[#051847] mt-1 font-mono">{{ $admin->username ? '@' . $admin->username : '-' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6]">
                    <span class="text-[11px] font-semibold text-slate-500 block">Email Login</span>
                    <p class="text-sm font-bold text-[#051847] mt-1 truncate">{{ $admin->email }}</p>
                </div>
                <div class="p-4 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6]">
                    <span class="text-[11px] font-semibold text-slate-500 block">Peran Pusat (MDM)</span>
                    <p class="text-sm font-bold text-[#1B4CB8] mt-1 uppercase">{{ $admin->master_role ?? 'superadmin' }}</p>
                </div>
            </div>

            <div class="pt-3 border-t border-[#EDF2FC] flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-500">
                    Perlu mengubah nama, email, atau kata sandi? Kelola langsung di Portal Master Data Yayasan.
                </p>
                <a href="{{ $mdmBaseUrl ?? 'https://mdm.putraharapan.my.id' }}"
                   target="_blank"
                   rel="noopener"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs shadow-sm transition">
                    <span>Buka Portal Master Data</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </section>
    @else
        <!-- Form Grid: Profil Dasar & Ubah Kata Sandi -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Card: Update Profile Information -->
        <div class="lg:col-span-7 modern-card p-6 sm:p-8">
            <div class="flex items-start gap-3 pb-4 border-b border-[#EDF2FC] mb-6">
                <div class="w-10 h-10 rounded-xl bg-[#EEF4FF] border border-[#C9DCFE] text-[#2563EB] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-[#051847] tracking-tight">Informasi Profil Akun</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Perbarui nama tampilan, alamat email login, atau nomor kontak administrator.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="profile_name" class="block text-xs font-semibold text-[#051847] mb-1.5">
                        Nama Lengkap Administrator <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="name"
                           id="profile_name"
                           value="{{ old('name', $admin->name) }}"
                           required
                           placeholder="Contoh: Administrator Yayasan Putra Harapan"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-[#DCE5F6] bg-white text-xs sm:text-sm text-[#051847] placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                    @error('name')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile_email" class="block text-xs font-semibold text-[#051847] mb-1.5">
                        Alamat Email Login <span class="text-rose-500">*</span>
                    </label>
                    <input type="email"
                           name="email"
                           id="profile_email"
                           value="{{ old('email', $admin->email) }}"
                           required
                           placeholder="admin@putraharapan.sch.id"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-[#DCE5F6] bg-white text-xs sm:text-sm text-[#051847] placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                    @error('email')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile_phone" class="block text-xs font-semibold text-[#051847] mb-1.5">
                        Nomor Kontak / WhatsApp (Opsional)
                    </label>
                    <input type="text"
                           name="phone"
                           id="profile_phone"
                           value="{{ old('phone', $admin->phone) }}"
                           placeholder="Contoh: 081234567890"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-[#DCE5F6] bg-white text-xs sm:text-sm text-[#051847] placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                    @error('phone')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-3 border-t border-[#EDF2FC] flex items-center justify-end">
                    <button type="submit"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs shadow-sm shadow-[#2563EB]/25 transition cursor-pointer">
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </div>

        <!-- Right Card: Change Password -->
        <div class="lg:col-span-5 modern-card p-6 sm:p-8"
             x-data="{ showCurrent: false, showNew: false, showConfirm: false }">
            <div class="flex items-start gap-3 pb-4 border-b border-[#EDF2FC] mb-6">
                <div class="w-10 h-10 rounded-xl bg-[#EEF4FF] border border-[#C9DCFE] text-[#0F327F] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-[#051847] tracking-tight">Keamanan &amp; Kata Sandi</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Gunakan minimal 8 karakter untuk menjaga keamanan akses pusat.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-xs font-semibold text-[#051847] mb-1.5">
                        Kata Sandi Saat Ini <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showCurrent ? 'text' : 'password'"
                               name="current_password"
                               id="current_password"
                               required
                               placeholder="Masukkan kata sandi aktif"
                               class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-[#DCE5F6] bg-white text-xs sm:text-sm text-[#051847] placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                        <button type="button"
                                @click="showCurrent = !showCurrent"
                                aria-label="Tampilkan atau sembunyikan kata sandi saat ini"
                                class="absolute inset-y-0 right-0 px-3 text-slate-400 hover:text-[#2563EB] transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-show="!showCurrent">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-show="showCurrent" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password" class="block text-xs font-semibold text-[#051847] mb-1.5">
                        Kata Sandi Baru <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showNew ? 'text' : 'password'"
                               name="password"
                               id="new_password"
                               required
                               placeholder="Minimal 8 karakter"
                               class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-[#DCE5F6] bg-white text-xs sm:text-sm text-[#051847] placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                        <button type="button"
                                @click="showNew = !showNew"
                                aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                class="absolute inset-y-0 right-0 px-3 text-slate-400 hover:text-[#2563EB] transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-show="!showNew">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-show="showNew" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-xs font-semibold text-[#051847] mb-1.5">
                        Konfirmasi Kata Sandi Baru <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showConfirm ? 'text' : 'password'"
                               name="password_confirmation"
                               id="new_password_confirmation"
                               required
                               placeholder="Ulangi kata sandi baru"
                               class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-[#DCE5F6] bg-white text-xs sm:text-sm text-[#051847] placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                        <button type="button"
                                @click="showConfirm = !showConfirm"
                                aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                class="absolute inset-y-0 right-0 px-3 text-slate-400 hover:text-[#2563EB] transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-show="!showConfirm">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-show="showConfirm" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#EDF2FC] flex items-center justify-end">
                    <button type="submit"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-[#051847] hover:bg-[#0F327F] text-white font-bold text-xs shadow-sm transition cursor-pointer">
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </div>
    </section>
    @endif
</div>
@endsection
