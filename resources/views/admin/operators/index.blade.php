@extends('layouts.admin')

@section('title', 'Manajemen Akun Operator')
@section('page_title', 'Manajemen Operator')

@section('content')
<div x-data="{
        showHandoverModal: {{ $errors->hasAny(['school_unit_id', 'existing_user_id', 'handover_mode']) ? 'true' : 'false' }},
        handoverUnitId: '{{ old('school_unit_id', '') }}',
        handoverUnitName: '',
        handoverMode: '{{ old('handover_mode', 'existing') }}',
        openHandover(unitId, unitName) {
            this.handoverUnitId = String(unitId);
            this.handoverUnitName = unitName;
            this.showHandoverModal = true;
        }
     }"
     class="space-y-6">

    <!-- Editorial Hero Showcase: Personil & Tim Operator SISPENA (Direct Leopold's Inspired Dynamic Visual) -->
    <section class="editorial-hero grid grid-cols-1 lg:grid-cols-12 gap-0 border border-[#E8E4DC] overflow-hidden shadow-sm">
        <!-- Left Side: Editorial Typography & Actions -->
        <div class="lg:col-span-7 p-6 sm:p-8 lg:p-10 flex flex-col justify-between bg-white space-y-6 relative z-10">
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                        <span class="w-2 h-2 rounded-full bg-[#00A2E9] animate-pulse"></span>
                        Pusat Tata Kelola &amp; Delegasi Personil
                    </span>
                    <span class="text-xs text-slate-400 font-mono">{{ $schoolUnits->count() }} Satuan Pendidikan &bull; {{ $operators->total() }} Akun</span>
                </div>

                <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-[#0B2545] leading-tight tracking-tight">
                    Unit Sekolah &amp; Personil Operator SISPENA
                </h1>

                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-xl">
                    Kelola delegasi penanggung jawab akreditasi untuk 6 satuan pendidikan Yayasan Putra Harapan (TPA, PAUD, TK, SD, SMP, SMA). Dilengkapi fitur <strong>Serah Terima PIC</strong> yang aman agar riwayat berkas dan simulasi SAW tetap utuh tanpa risiko mutasi data.
                </p>
            </div>

            <div class="pt-2">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.operators.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0B2545] hover:bg-[#081D36] text-white font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                        <svg class="w-3.5 h-3.5 text-[#00A2E9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Buat Akun Operator</span>
                    </a>

                    <a href="#daftar-unit"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#E2DDD5] bg-[#FAF8F5] hover:bg-[#F3EFE9] text-[#0B2545] font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                        <svg class="w-3.5 h-3.5 text-[#00A2E9]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span>Lihat 6 Satuan Pendidikan</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Right Side: Dynamic Educator & Personnel Visual Console -->
        <div class="lg:col-span-5 bg-gradient-to-br from-[#FDFCFB] via-[#F6F3EE] to-[#EAE3D9] border-t lg:border-t-0 lg:border-l border-[#E8E4DC] p-6 sm:p-8 flex flex-col items-center justify-center relative overflow-hidden select-none">
            <!-- Subtle Radial Aura -->
            <div class="absolute inset-0 bg-radial from-[#00A2E9]/10 via-transparent to-transparent pointer-events-none animate-pulse-glow"></div>

            <div class="relative z-10 w-full max-w-sm space-y-4">
                <!-- Personil Team Card -->
                <div class="bg-white/95 backdrop-blur-md rounded-2xl p-5 border border-[#E8E4DC] shadow-lg transition-all duration-300 hover:shadow-xl">
                    <div class="flex items-center justify-between pb-3 border-b border-[#F1ECE5]">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span class="text-xs font-bold text-[#0B2545] tracking-wide uppercase">Tim Pengelola Akreditasi</span>
                        </div>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-[#FAF8F5] text-slate-600 border border-[#E8E4DC]">
                            Yayasan Putra Harapan
                        </span>
                    </div>

                    <!-- Stacked Avatar & Personnel Role Cluster -->
                    <div class="py-4 space-y-3">
                        <!-- Role 1: Administrator Yayasan -->
                        <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-[#FAF8F5] border border-[#EFECE6] transition hover:bg-white hover:border-[#D8D2C7]">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-[#0B2545] text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                    AY
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-[#0B2545]">Administrator Yayasan</p>
                                    <p class="text-[10px] text-slate-500">Supervisi &amp; Validasi Bukti Fisik</p>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EBF8FD] text-[#00A2E9] border border-[#B9E3F8]">
                                Admin
                            </span>
                        </div>

                        <!-- Role 2: Operator SISPENA DASMEN -->
                        <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-[#FAF8F5] border border-[#EFECE6] transition hover:bg-white hover:border-[#D8D2C7]">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-[#2563EB] text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                    OD
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-[#0B2545]">PIC SISPENA DASMEN</p>
                                    <p class="text-[10px] text-slate-500">SD, SMP, &amp; SMA Putra Harapan</p>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                3 Satuan
                            </span>
                        </div>

                        <!-- Role 3: Operator SISPENA PAUD -->
                        <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-[#FAF8F5] border border-[#EFECE6] transition hover:bg-white hover:border-[#D8D2C7]">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-[#0D9488] text-white font-bold text-xs flex items-center justify-center shadow-xs">
                                    OP
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-[#0B2545]">PIC SISPENA PAUD</p>
                                    <p class="text-[10px] text-slate-500">TPA, PAUD, &amp; TK Putra Harapan</p>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-teal-50 text-teal-700 border border-teal-200">
                                3 Satuan
                            </span>
                        </div>
                    </div>

                    <!-- Handover Assurance Badge -->
                    <div class="pt-2 border-t border-[#F1ECE5] flex items-center justify-between text-[11px] text-slate-500">
                        <span class="flex items-center gap-1.5 text-emerald-700 font-semibold">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            Handover PIC Terproteksi
                        </span>
                        <span class="font-mono text-[#00A2E9]">SISPENA 2026</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 6 School Units Governance & SISPENA PIC Handover Section -->
    <section id="daftar-unit" class="modern-card p-5 sm:p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#E8E4DC]">
            <div>
                <h2 class="font-editorial text-2xl font-bold text-[#0B2545]">
                    Satuan Pendidikan &amp; Penanggung Jawab SISPENA
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Drive berkas bukti fisik &amp; riwayat simulasi akreditasi tersimpan permanen per unit. Klik <strong>Serah Terima PIC</strong> bila terjadi rotasi operator.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($schoolUnits as $unit)
                @php
                    $activeAssign = $unit->activeAssignment;
                    $activeHolder = $activeAssign?->user;
                    $scope = $unit->jenjang->regulationScope();
                    $unitTheme = $unit->jenjang->themeColors();
                    $unitImg = asset('images/units/' . strtolower($unit->jenjang->value) . '.jpg');
                @endphp
                <div class="p-4 rounded-xl border border-[#E8E4DC] bg-white hover:border-[#00A2E9]/40 hover:shadow-md transition-all duration-200 flex flex-col justify-between gap-3"
                     style="border-top: 3.5px solid {{ $unitTheme['primary'] }};">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $unit->jenjang->badgeClasses() }}">
                                {{ $unit->jenjang->label() }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold border {{ $scope->badgeClasses() }}">
                                {{ $scope->label() }}
                            </span>
                        </div>

                        <!-- Unit Identity with Authentic Photo / Logo -->
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl bg-[#FAF8F5] border border-[#E8E4DC] p-1.5 shrink-0 flex items-center justify-center overflow-hidden shadow-2xs group-hover:scale-105 transition-transform">
                                <img src="{{ $unitImg }}"
                                     alt="{{ $unit->name }}"
                                     class="w-full h-full object-contain">
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="font-editorial text-base font-bold text-[#0B2545] leading-snug truncate">{{ $unit->name }}</h3>
                                <p class="text-[11px] text-slate-400 font-mono">NPSN: {{ $unit->npsn ?: 'Belum diisi' }}</p>
                            </div>
                        </div>

                        <!-- Active Personnel / PIC Box -->
                        <div class="p-3 rounded-lg bg-[#FAF8F5] border border-[#E8E4DC] text-xs space-y-2">
                            <div class="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                <span>Operator SISPENA Aktif</span>
                                @if ($activeHolder)
                                    <span class="flex items-center gap-1 text-emerald-700 font-semibold lowercase">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        bertugas
                                    </span>
                                @endif
                            </div>

                            @if ($activeHolder)
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-[#0B2545] text-white font-bold text-xs flex items-center justify-center shrink-0 shadow-2xs">
                                        {{ strtoupper(substr($activeHolder->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-slate-900 truncate text-xs">{{ $activeHolder->name }}</p>
                                        <p class="text-[11px] text-slate-500 truncate">{{ $activeHolder->email }}</p>
                                    </div>
                                </div>
                                @if ($activeAssign->sispena_account)
                                    <div class="pt-1">
                                        <span class="inline-block px-2 py-0.5 rounded bg-white text-slate-700 border border-[#E8E4DC] font-mono text-[10px]">
                                            Akun: {{ $activeAssign->sispena_account }}
                                        </span>
                                    </div>
                                @endif
                            @else
                                <div class="py-2 text-center">
                                    <p class="text-xs font-medium text-amber-700">Belum ada penanggung jawab aktif</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#E8E4DC] text-[11px] text-slate-500">
                        <span>{{ $unit->archive_files_count }} Berkas &bull; {{ $unit->predictions_count }} Simulasi</span>
                        <button type="button"
                                @click="openHandover({{ $unit->id }}, {{ \Illuminate\Support\Js::from($unit->name) }})"
                                class="px-2.5 py-1 rounded-lg border border-[#E2DDD5] bg-white hover:bg-[#FAF8F5] text-[#0B2545] font-semibold text-[11px] shadow-2xs transition cursor-pointer shrink-0">
                            Serah Terima PIC
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Filter & Search Bar -->
    <div class="modern-card p-4">
        <form method="GET" action="{{ route('admin.operators.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-5">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Cari Operator / Sekolah</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Nama, email, sekolah, atau NPSN..."
                           class="w-full pl-9 pr-3.5 py-2 rounded-lg border border-[#E2DDD5] bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10 transition">
                </div>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jenjang</label>
                <select name="jenjang"
                        class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] bg-white text-xs text-slate-900 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10 transition">
                    <option value="semua">Semua Jenjang</option>
                    @foreach ($jenjangOptions as $jenjang)
                        <option value="{{ $jenjang->value }}" @selected(request('jenjang') === $jenjang->value)>
                            {{ $jenjang->label() }} &mdash; {{ $jenjang->fullName() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Status Akun</label>
                <select name="status"
                        class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] bg-white text-xs text-slate-900 focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10 transition">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="lg:col-span-2 flex items-end gap-2">
                <button type="submit"
                        class="flex-1 py-2 px-3.5 rounded-lg bg-[#0B2545] hover:bg-[#081D36] text-white font-semibold text-xs shadow-2xs transition cursor-pointer">
                    Filter
                </button>
                @if (request()->hasAny(['search', 'jenjang', 'status']))
                    <a href="{{ route('admin.operators.index') }}"
                       class="py-2 px-3 rounded-lg border border-[#E2DDD5] bg-white hover:bg-[#FAF8F5] text-slate-600 text-xs font-semibold transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Operator List Container -->
    <div class="modern-card overflow-hidden">
        @if ($operators->isEmpty())
            <x-admin.empty-state
                title="Belum ada akun operator ditemukan"
                description="Tambahkan akun operator agar masing-masing jenjang sekolah dapat mengarsipkan dokumen dan melakukan prediksi akreditasi."
                :actionUrl="route('admin.operators.create')"
                actionLabel="+ Buat Akun Operator">
                <x-slot:icon>
                    <svg class="w-8 h-8 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </x-slot:icon>
            </x-admin.empty-state>
        @else
            <!-- Desktop Table View -->
            <div class="hidden lg:block overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Operator &amp; Kontak</th>
                            <th>Jenjang</th>
                            <th>Satuan Pendidikan</th>
                            <th class="text-center">Dokumen</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($operators as $operator)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-lg bg-[#0B2545] text-white font-bold flex items-center justify-center text-xs shrink-0">
                                            {{ strtoupper(substr($operator->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 truncate">{{ $operator->name }}</p>
                                            <p class="text-[11px] text-slate-500 truncate">{{ $operator->email }}</p>
                                            @if ($operator->phone)
                                                <p class="text-[10px] text-slate-400">{{ $operator->phone }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($operator->jenjang)
                                        <div class="flex flex-col items-start gap-0.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border {{ $operator->jenjang->badgeClasses() }}">
                                                {{ $operator->jenjang->label() }}
                                            </span>
                                            <span class="text-[10px] text-slate-400">
                                                Akreditasi {{ $operator->jenjang->regulationScope()->label() }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td>
                                    <p class="font-medium text-slate-900">{{ $operator->effectiveSchoolName() }}</p>
                                    <p class="text-[11px] text-slate-400">
                                        NPSN: {{ $operator->schoolUnit?->npsn ?: ($operator->npsn ?: 'Belum diisi') }}
                                        @if ($operator->activeOperatorAssignment?->sispena_account)
                                            &bull; <span class="font-mono text-slate-600">{{ $operator->activeOperatorAssignment->sispena_account }}</span>
                                        @endif
                                    </p>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.monitoring.index', ['operator_id' => $operator->id]) }}"
                                       class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#FAF8F5] border border-[#E8E4DC] hover:bg-[#F3EFE9] text-slate-700 text-[11px] font-semibold transition">
                                        {{ $operator->prediction_docs_count }} Berkas
                                    </a>
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('admin.operators.toggle-status', $operator) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                title="Klik untuk ubah status"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border transition cursor-pointer {{ $operator->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 border-slate-200 hover:bg-slate-200' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $operator->is_active ? 'bg-emerald-600' : 'bg-slate-400' }}"></span>
                                            {{ $operator->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </td>
                                <td class="text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.operators.edit', $operator) }}"
                                           class="px-2.5 py-1 rounded-lg border border-[#E2DDD5] bg-white hover:bg-[#FAF8F5] text-slate-700 text-xs font-semibold shadow-2xs transition"
                                           title="Edit Akun">
                                            Edit
                                        </a>
                                        <form method="POST"
                                              action="{{ route('admin.operators.destroy', [$operator, 'revoke_only' => 1]) }}"
                                              data-confirm="Cabut akses SISPENA/SIAKRE dari {{ $operator->name }}? Akun pusat Yayasan serta file unit sekolah akan tetap aman."
                                              data-confirm-title="Cabut Akses SISPENA"
                                              data-confirm-button="Ya, Cabut Akses"
                                              data-confirm-variant="warning">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 text-xs font-semibold shadow-2xs transition cursor-pointer"
                                                    title="Cabut Akses SIAKRE">
                                                Cabut
                                            </button>
                                        </form>
                                        <form method="POST"
                                              action="{{ route('admin.operators.destroy', $operator) }}"
                                              data-confirm="Hapus permanen akun {{ $operator->name }} dari tabel users?"
                                              data-confirm-title="Hapus Permanen Akun"
                                              data-confirm-button="Ya, Hapus Permanen"
                                              data-confirm-variant="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                    title="Hapus Akun">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View (< lg) -->
            <div class="lg:hidden divide-y divide-[#F1ECE5]">
                @foreach ($operators as $operator)
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-[#0B2545] text-white font-bold flex items-center justify-center text-xs shrink-0">
                                    {{ strtoupper(substr($operator->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900 text-xs truncate">{{ $operator->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $operator->email }}</p>
                                </div>
                            </div>
                            @if ($operator->jenjang)
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border shrink-0 {{ $operator->jenjang->badgeClasses() }}">
                                    {{ $operator->jenjang->label() }}
                                </span>
                            @endif
                        </div>

                        <div class="bg-[#FAF8F5] rounded-xl p-3 text-xs space-y-1.5 border border-[#E8E4DC]">
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Sekolah:</span>
                                <span class="font-medium text-slate-900 text-right">{{ $operator->school_name }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">NPSN:</span>
                                <span class="text-slate-700">{{ $operator->npsn ?: '-' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Dokumen Prediksi:</span>
                                <a href="{{ route('admin.monitoring.index', ['operator_id' => $operator->id]) }}" class="font-semibold text-[#00A2E9]">
                                    {{ $operator->prediction_docs_count }} Berkas &rarr;
                                </a>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <form method="POST" action="{{ route('admin.operators.toggle-status', $operator) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $operator->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                    {{ $operator->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>

                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('admin.operators.edit', $operator) }}"
                                   class="px-2.5 py-1 rounded-lg border border-[#E2DDD5] bg-white hover:bg-[#FAF8F5] text-slate-700 font-semibold text-xs shadow-2xs">
                                    Edit
                                </a>
                                <form method="POST"
                                      action="{{ route('admin.operators.destroy', $operator) }}"
                                      data-confirm="Hapus akun operator {{ $operator->name }}?"
                                      data-confirm-title="Hapus Akun Operator"
                                      data-confirm-button="Ya, Hapus"
                                      data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 text-rose-600 font-semibold text-xs">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($operators->hasPages())
                <div class="px-6 py-3 border-t border-[#E8E4DC] bg-[#FAF8F5]">
                    {{ $operators->links() }}
                </div>
            @endif
        @endif
    </div>

    <!-- Modal Serah Terima SISPENA -->
    <div x-show="showHandoverModal"
         x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         style="display: none;">
        <div @click.outside="showHandoverModal = false"
             class="w-full max-w-xl bg-white rounded-2xl shadow-xl border border-[#E8E4DC] overflow-hidden">
            <div class="px-6 py-4 bg-[#FAF8F5] border-b border-[#E8E4DC] flex items-center justify-between">
                <div>
                    <h3 class="font-editorial text-lg font-bold text-[#0B2545]">Serah Terima Operator SISPENA</h3>
                    <p class="text-xs text-slate-500" x-text="'Unit Sekolah: ' + (handoverUnitName || 'Pilih Unit')"></p>
                </div>
                <button type="button" @click="showHandoverModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-[#E8E4DC] transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.operators.handover') }}" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="school_unit_id" :value="handoverUnitId">

                <div class="p-3.5 rounded-xl bg-[#EBF8FD] border border-[#B9E3F8] text-xs text-[#0B2545] leading-relaxed">
                    <strong>Keamanan Data:</strong> Petugas lama otomatis dicabut akses SISPENA-nya dari SIAKRE tanpa menghapus akunnya di database pusat Yayasan. Seluruh <strong>Drive Arsip &amp; Riwayat Prediksi SAW</strong> unit tetap utuh dan langsung diteruskan ke petugas baru.
                </div>

                <div class="flex gap-2">
                    <button type="button"
                            @click="handoverMode = 'existing'"
                            :class="handoverMode === 'existing' ? 'bg-[#0B2545] text-white font-semibold' : 'bg-[#FAF8F5] text-slate-700 hover:bg-[#F3EFE9] border border-[#E8E4DC]'"
                            class="flex-1 py-2 px-3 rounded-xl text-xs transition cursor-pointer">
                        Pilih Akun Pusat Yayasan
                    </button>
                    <button type="button"
                            @click="handoverMode = 'new'"
                            :class="handoverMode === 'new' ? 'bg-[#0B2545] text-white font-semibold' : 'bg-[#FAF8F5] text-slate-700 hover:bg-[#F3EFE9] border border-[#E8E4DC]'"
                            class="flex-1 py-2 px-3 rounded-xl text-xs transition cursor-pointer">
                        Daftarkan Guru Pengganti Baru
                    </button>
                </div>
                <input type="hidden" name="handover_mode" :value="handoverMode">

                <div x-show="handoverMode === 'existing'" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Guru / Staf dari Database Yayasan *</label>
                        <select name="existing_user_id"
                                :disabled="handoverMode !== 'existing'"
                                class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] bg-white text-xs font-medium focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10">
                            <option value="">-- Pilih Akun Yayasan --</option>
                            @foreach ($yayasanUsers as $yUser)
                                <option value="{{ $yUser->id }}" @selected(old('existing_user_id') == $yUser->id)>
                                    {{ $yUser->name }} ({{ $yUser->email }}) — {{ $yUser->role->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('existing_user_id')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div x-show="handoverMode === 'new'" class="space-y-3" style="display: none;">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Guru Pengganti *</label>
                        <input type="text" name="name" :disabled="handoverMode !== 'new'" value="{{ old('name') }}"
                               placeholder="Contoh: Sri Wahyuni, S.Pd"
                               class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] text-xs focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10">
                        @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                            <input type="email" name="email" :disabled="handoverMode !== 'new'" value="{{ old('email') }}"
                                   placeholder="guru.sd@putraharapan.sch.id"
                                   class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] text-xs focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10">
                            @error('email') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Awal *</label>
                            <input type="password" name="password" :disabled="handoverMode !== 'new'"
                                   placeholder="Minimal 8 karakter"
                                   class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] text-xs focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10">
                            @error('password') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">ID Akun SISPENA (Opsional)</label>
                        <input type="text" name="sispena_account" value="{{ old('sispena_account') }}"
                               placeholder="Contoh: SISPENA-20201002"
                               class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] text-xs focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Serah Terima (Opsional)</label>
                        <input type="text" name="notes" value="{{ old('notes') }}"
                               placeholder="SK Pengangkatan Operator 2026"
                               class="w-full px-3 py-2 rounded-lg border border-[#E2DDD5] text-xs focus:outline-none focus:border-[#00A2E9] focus:ring-3 focus:ring-[#00A2E9]/10">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-[#E8E4DC]">
                    <button type="button" @click="showHandoverModal = false"
                            class="px-4 py-2 rounded-xl border border-[#E2DDD5] bg-white hover:bg-[#FAF8F5] text-slate-700 text-xs font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-[#0B2545] hover:bg-[#081D36] text-white text-xs font-semibold shadow-2xs cursor-pointer">
                        Simpan &amp; Teruskan Data Unit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
