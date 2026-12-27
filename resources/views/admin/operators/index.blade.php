@extends('layouts.admin')

@section('title', 'Manajemen Akun Operator')
@section('page_title', 'Manajemen Operator')

@section('content')
<div x-data="{
        showHandoverModal: {{ $errors->hasAny(['school_unit_id', 'existing_user_id', 'master_user_id', 'handover_mode', 'assignment_action']) ? 'true' : 'false' }},
        handoverUnitId: '{{ old('school_unit_id', '') }}',
        handoverUnitName: '',
        assignmentAction: '{{ old('assignment_action', 'add') }}',
        handoverMode: '{{ old('handover_mode', ($mdmEnabled ?? false) ? 'mdm' : 'existing') }}',
        copiedKey: null,
        openAssignmentModal(unitId, unitName, action = 'add') {
            this.handoverUnitId = String(unitId);
            this.handoverUnitName = unitName;
            this.assignmentAction = action;
            this.showHandoverModal = true;
        },
        copyText(text, key) {
            if (!text) return;
            const markCopied = () => {
                this.copiedKey = key;
                setTimeout(() => {
                    if (this.copiedKey === key) this.copiedKey = null;
                }, 2200);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(markCopied).catch(() => this.fallbackCopy(text, markCopied));
            } else {
                this.fallbackCopy(text, markCopied);
            }
        },
        fallbackCopy(text, onDone) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                onDone();
            } finally {
                document.body.removeChild(ta);
            }
        }
     }"
     class="space-y-6">

    <!-- Clean Top Header Card -->
    <section class="modern-card p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="space-y-2.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]">
                    <span class="w-2 h-2 rounded-full bg-[#2563EB] animate-pulse"></span>
                    {{ ($mdmEnabled ?? false) ? 'Terhubung ke Master Data Yayasan' : 'Pusat Tata Kelola & Delegasi Personil' }}
                </span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#051847] leading-tight tracking-tight">
                Unit Sekolah &amp; <span class="adm-text-gradient">Operator SISPENA</span>
            </h1>

            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-2xl">
                @if ($mdmEnabled ?? false)
                    Kelola penugasan Operator SISPENA dari akun pegawai aktif Master Data Yayasan untuk 6 satuan pendidikan terakreditasi (TPA, PAUD, TK, SD, SMP, SMA).
                @else
                    Kelola delegasi penanggung jawab akreditasi untuk 6 satuan pendidikan Yayasan Putra Harapan (TPA, PAUD, TK, SD, SMP, SMA). Gunakan <strong>Serah Terima PJ</strong> bila terjadi pergantian operator agar berkas unit tetap aman.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('admin.operators.create') }}"
               class="btn-sheen inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs shadow-md shadow-[#2563EB]/25 transition hover:-translate-y-0.5 duration-200">
                <svg class="w-4 h-4 text-[#C9DCFE]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span>{{ ($mdmEnabled ?? false) ? 'Undang & Tugaskan Operator' : 'Buat Akun Operator' }}</span>
            </a>

            @if ($mdmEnabled ?? false)
                <form method="POST" action="{{ route('admin.operators.sync-mdm') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#C9DCFE] bg-white hover:bg-[#EEF4FF] text-[#1B4CB8] font-bold text-xs shadow-2xs transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Sinkronkan MDM</span>
                    </button>
                </form>
            @endif

            <a href="#daftar-unit"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#C9DCFE] bg-[#EEF4FF]/70 hover:bg-[#C9DCFE]/45 text-[#051847] font-semibold text-xs shadow-2xs transition hover:-translate-y-0.5 duration-200">
                <span>Lihat 6 Satuan Pendidikan</span>
            </a>
        </div>
    </section>

    @php
        $ssoEnabled = app(\App\Services\OidcSsoService::class)->isEnabled();
    @endphp
    @if (session('generated_invite'))
        @php
            $invite = session('generated_invite');
            $isSsoNotice = $ssoEnabled || (bool) ($invite['sso_mode'] ?? false);
            $flashUrl = $isSsoNotice ? route('login') : $invite['url'];
            $flashMessage = $isSsoNotice
                ? "Halo {$invite['operator_name']},\nAnda telah ditugaskan sebagai Operator Akreditasi unit *{$invite['unit_name']}* pada portal *SIAKRE Yayasan Putra Harapan*.\n\nSilakan buka portal SIAKRE berikut lalu klik *Masuk melalui SSO Portal Yayasan* menggunakan akun & kata sandi SSO Yayasan Anda:\n{$flashUrl}"
                : ($invite['whatsapp_message'] ?? $invite['url']);
        @endphp
        <section class="modern-card p-5 sm:p-6 bg-gradient-to-r from-[#EEF4FF] via-white to-[#F5F8FE] border-[#6091F4] shadow-md space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#2563EB] text-white">
                        <span>{{ $isSsoNotice ? 'Akses Operator Diaktifkan (Login SSO)' : 'Tautan Undangan Operator Siap Dikirim' }}</span>
                    </div>
                    <h2 class="text-base sm:text-lg font-extrabold text-[#051847]">
                        {{ $invite['operator_name'] }} &bull; {{ $invite['unit_name'] }}
                    </h2>
                    <p class="text-xs text-slate-600">
                        @if ($isSsoNotice)
                            Akses unit telah diaktifkan untuk <strong>{{ $invite['operator_name'] }}</strong> ({{ $invite['operator_email'] }}). Yang bersangkutan dapat langsung masuk melalui tombol <strong>Masuk melalui SSO Portal Yayasan</strong> tanpa perlu membuat kata sandi baru.
                        @else
                            Kirimkan tautan di bawah kepada <strong>{{ $invite['operator_name'] }}</strong> ({{ $invite['operator_email'] }}) agar yang bersangkutan dapat membuat kata sandinya sendiri. Berlaku hingga <strong>{{ $invite['expires_at_label'] }}</strong> (sekali pakai).
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button"
                            @click="copyText({{ \Illuminate\Support\Js::from($flashMessage) }}, 'flash-url')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white font-bold text-xs shadow-2xs transition cursor-pointer">
                        <span x-text="copiedKey === 'flash-url' ? 'Tersalin!' : {{ $isSsoNotice ? "'Salin Pemberitahuan Akses'" : "'Salin Link Undangan'" }}"></span>
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <input type="text"
                       readonly
                       value="{{ $flashUrl }}"
                       onclick="this.select()"
                       class="w-full px-3.5 py-2 rounded-xl border border-[#C9DCFE] bg-white text-xs font-mono text-[#051847] focus:outline-none">
            </div>
        </section>
    @endif

    <!-- 6 School Units Governance & SISPENA Multi-Operator Team Section -->
    <section id="daftar-unit" class="modern-card p-5 sm:p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#DCE5F6]">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-[#051847] tracking-tight">
                    Satuan Pendidikan &amp; Tim Operator SISPENA
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Setiap satuan pendidikan dapat memiliki lebih dari 1 operator aktif. Klik <strong>+ Tambah / Undang</strong> untuk menambah anggota tim, atau <strong>Ganti PJ</strong> bila mengganti seluruh petugas lama.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($schoolUnits as $unit)
                @php
                    $activeAssignments = $unit->activeAssignments;
                    $activeCount = $activeAssignments->count();
                    $scope = $unit->jenjang->regulationScope();
                    $unitTheme = $unit->jenjang->themeColors();
                    $relUnitImg = in_array($unit->jenjang, [\App\Enums\Jenjang::Tpa, \App\Enums\Jenjang::Paud, \App\Enums\Jenjang::Tk], true)
                        ? 'images/logo-paud-putra-harapan.png'
                        : ('images/units/' . strtolower($unit->jenjang->value) . '.jpg');
                    $unitImg = asset($relUnitImg) . '?v=' . (@filemtime(public_path($relUnitImg)) ?: '2');
                @endphp
                <div class="p-4 rounded-xl border border-[#DCE5F6] bg-white hover:border-[#6091F4] hover:shadow-md transition-all duration-200 flex flex-col justify-between gap-3"
                     style="border-top: 3.5px solid {{ $unitTheme['primary'] }};">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $unit->jenjang->badgeClasses() }}">
                                {{ $unit->displayCode() }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold border {{ $scope->badgeClasses() }}">
                                Pedoman {{ $scope->label() }}
                            </span>
                        </div>

                        <!-- Unit Identity with Authentic Photo / Logo -->
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6] p-1.5 shrink-0 flex items-center justify-center overflow-hidden shadow-2xs group-hover:scale-105 transition-transform">
                                <img src="{{ $unitImg }}"
                                     alt="{{ $unit->displayName() }}"
                                     class="w-full h-full object-contain">
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-base font-extrabold text-[#051847] leading-snug truncate">{{ $unit->displayName() }}</h3>
                                <p class="text-[11px] text-slate-400 font-mono">
                                    NPSN: {{ $unit->npsn ?: 'Belum diisi' }}
                                    @if ($unit->student_count !== null || $unit->staff_count !== null)
                                        &bull; {{ $unit->student_count ?? 0 }} Siswa &bull; {{ $unit->staff_count ?? 0 }} Guru/Staf
                                    @endif
                                </p>
                                @if ($unit->headmaster_name)
                                    <p class="text-[11px] text-slate-500 truncate">Kepsek: {{ $unit->headmaster_name }}</p>
                                @endif
                            </div>
                        </div>

                        <!-- Active Personnel / Multi-Operator Team Box -->
                        <div class="p-3 rounded-xl bg-[#F5F8FE] border border-[#DCE5F6] text-xs space-y-2">
                            <div class="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                <span>Tim Operator SISPENA ({{ $activeCount }})</span>
                                @if ($activeCount > 0)
                                    <span class="flex items-center gap-1 text-emerald-700 font-semibold lowercase">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        {{ $activeCount }} bertugas
                                    </span>
                                @endif
                            </div>

                            @if ($activeCount > 0)
                                <div class="space-y-2 max-h-40 overflow-y-auto pr-0.5">
                                    @foreach ($activeAssignments as $assign)
                                        @php
                                            $holder = $assign->user;
                                        @endphp
                                        @if ($holder)
                                            @php
                                                $holderInviteUrl = $holder->pendingInvitation?->claimUrl();
                                                $holderInvitePayload = $holder->pendingInvitation?->whatsappMessage() ?? $holderInviteUrl;
                                            @endphp
                                            <div class="p-2 rounded-lg bg-white border border-[#DCE5F6] flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-2 min-w-0 flex-1">
                                                    <div class="w-7 h-7 rounded-full bg-[#051847] text-white font-bold text-[10px] flex items-center justify-center shrink-0 shadow-2xs">
                                                        {{ strtoupper(substr($holder->name, 0, 2)) }}
                                                    </div>
                                                    <div class="min-w-0 flex-1">
                                                        <p class="font-semibold text-[#051847] truncate text-xs">{{ $holder->name }}</p>
                                                        <p class="text-[10px] text-slate-500 truncate">{{ $holder->email }}</p>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-1 shrink-0">
                                                    @if ($ssoEnabled)
                                                        <button type="button"
                                                                @click="copyText({{ \Illuminate\Support\Js::from("Halo {$holder->name},\nAnda telah ditugaskan sebagai Operator Akreditasi unit *{$unit->displayName()}* pada portal *SIAKRE Yayasan Putra Harapan*.\n\nSilakan buka portal SIAKRE berikut lalu klik *Masuk melalui SSO Portal Yayasan* menggunakan akun & kata sandi SSO Yayasan Anda:\n" . route('login')) }}, 'card-' + {{ $holder->id }})"
                                                                class="px-2 py-0.5 rounded bg-[#EEF4FF] hover:bg-[#C9DCFE] text-[#1B4CB8] border border-[#C9DCFE] text-[10px] font-bold transition cursor-pointer"
                                                                title="Salin pemberitahuan login SSO">
                                                            <span x-text="copiedKey === 'card-' + {{ $holder->id }} ? 'Tersalin!' : 'Salin Info SSO'"></span>
                                                        </button>
                                                    @elseif ($holderInviteUrl)
                                                        <button type="button"
                                                                @click="copyText({{ \Illuminate\Support\Js::from($holderInvitePayload) }}, 'card-' + {{ $holder->id }})"
                                                                class="px-2 py-0.5 rounded bg-[#EEF4FF] hover:bg-[#C9DCFE] text-[#1B4CB8] border border-[#C9DCFE] text-[10px] font-bold transition cursor-pointer"
                                                                title="Salin teks dan link undangan aktivasi">
                                                            <span x-text="copiedKey === 'card-' + {{ $holder->id }} ? 'Tersalin!' : 'Salin Undangan'"></span>
                                                        </button>
                                                    @elseif ($holder->hasClaimedInvitePassword())
                                                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-bold">
                                                            Teraktivasi
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <div class="py-2 text-center">
                                    <p class="text-xs font-medium text-amber-700">Belum ada penanggung jawab aktif</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#DCE5F6] text-[11px] text-slate-500">
                        <span>{{ $unit->archive_files_count }} Berkas &bull; {{ $unit->predictions_count }} Simulasi</span>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button"
                                    @click="openAssignmentModal({{ $unit->id }}, {{ \Illuminate\Support\Js::from($unit->displayName()) }}, 'add')"
                                    class="px-2.5 py-1 rounded-lg bg-[#051847] hover:bg-[#1B4CB8] text-white font-bold text-[11px] shadow-2xs transition cursor-pointer">
                                + Undang / Tambah
                            </button>
                            @if ($activeCount > 0)
                                <button type="button"
                                        @click="openAssignmentModal({{ $unit->id }}, {{ \Illuminate\Support\Js::from($unit->displayName()) }}, 'replace')"
                                        class="px-2.5 py-1 rounded-lg border border-[#C9DCFE] bg-[#EEF4FF] hover:bg-[#C9DCFE]/60 text-[#0F327F] font-bold text-[11px] shadow-2xs transition cursor-pointer">
                                    Ganti PJ
                                </button>
                            @endif
                        </div>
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
                           class="w-full pl-9 pr-3.5 py-2 rounded-lg border border-[#C9DCFE] bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10 transition">
                </div>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jenjang</label>
                <select name="jenjang"
                        class="w-full px-3 py-2 rounded-lg border border-[#C9DCFE] bg-white text-xs text-slate-900 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10 transition">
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
                        class="w-full px-3 py-2 rounded-lg border border-[#C9DCFE] bg-white text-xs text-slate-900 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10 transition">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="lg:col-span-2 flex items-end gap-2">
                <button type="submit"
                        class="flex-1 py-2 px-3.5 rounded-lg bg-[#051847] hover:bg-[#1B4CB8] text-white font-semibold text-xs shadow-2xs transition cursor-pointer">
                    Filter
                </button>
                @if (request()->hasAny(['search', 'jenjang', 'status']))
                    <a href="{{ route('admin.operators.index') }}"
                       class="py-2 px-3 rounded-lg border border-[#C9DCFE] bg-white hover:bg-[#F5F8FE] text-slate-600 text-xs font-semibold transition">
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
                                        <div class="w-8 h-8 rounded-lg bg-[#051847] text-white font-bold flex items-center justify-center text-xs shrink-0">
                                            {{ strtoupper(substr($operator->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <p class="font-semibold text-slate-900 truncate">{{ $operator->name }}</p>
                                                @if ($operator->isMasterManaged())
                                                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE] shrink-0">
                                                        MDM
                                                    </span>
                                                @endif
                                            </div>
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
                                                {{ $operator->schoolUnit?->displayCode() ?: $operator->jenjang->label() }}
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
                                       class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#F5F8FE] border border-[#DCE5F6] hover:bg-[#EEF4FF] text-slate-700 text-[11px] font-semibold transition">
                                        {{ $operator->prediction_docs_count }} Berkas
                                    </a>
                                </td>
                                <td class="text-center">
                                    <div class="inline-flex flex-col items-center gap-1">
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
                                        @if ($ssoEnabled && $operator->is_active)
                                            <span class="text-[9px] font-semibold text-[#1B4CB8]">Login via SSO</span>
                                        @elseif ($operator->hasClaimedInvitePassword())
                                            <span class="text-[9px] font-semibold text-emerald-700">Sandi Teraktivasi</span>
                                        @elseif ($operator->pendingInvitation)
                                            <span class="text-[9px] font-semibold text-amber-600">Menunggu Klaim</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-right">
                                    @php
                                        $pendingUrl = $operator->pendingInvitation?->claimUrl();
                                        $pendingPayload = $operator->pendingInvitation?->whatsappMessage() ?? $pendingUrl;
                                    @endphp
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($ssoEnabled && $operator->is_active)
                                            <button type="button"
                                                    @click="copyText({{ \Illuminate\Support\Js::from("Halo {$operator->name},\nAnda telah ditugaskan sebagai Operator Akreditasi unit *{$operator->effectiveSchoolName()}* pada portal *SIAKRE Yayasan Putra Harapan*.\n\nSilakan buka portal SIAKRE berikut lalu klik *Masuk melalui SSO Portal Yayasan* menggunakan akun & kata sandi SSO Yayasan Anda:\n" . route('login')) }}, 'row-' + {{ $operator->id }})"
                                                    class="px-2.5 py-1 rounded-lg border border-[#C9DCFE] bg-[#EEF4FF] hover:bg-[#C9DCFE] text-[#1B4CB8] text-xs font-bold shadow-2xs transition cursor-pointer"
                                                    title="Salin pemberitahuan login SSO">
                                                <span x-text="copiedKey === 'row-' + {{ $operator->id }} ? 'Tersalin!' : 'Salin Info SSO'"></span>
                                            </button>
                                        @else
                                            @if ($pendingUrl)
                                                <button type="button"
                                                        @click="copyText({{ \Illuminate\Support\Js::from($pendingPayload) }}, 'row-' + {{ $operator->id }})"
                                                        class="px-2.5 py-1 rounded-lg border border-[#C9DCFE] bg-[#EEF4FF] hover:bg-[#C9DCFE] text-[#1B4CB8] text-xs font-bold shadow-2xs transition cursor-pointer"
                                                        title="Salin teks dan link undangan aktivasi">
                                                    <span x-text="copiedKey === 'row-' + {{ $operator->id }} ? 'Tersalin!' : 'Salin Link Undangan'"></span>
                                                </button>
                                            @endif
                                            @if ($operator->is_active)
                                                <form method="POST" action="{{ route('admin.operators.invite', $operator) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="px-2.5 py-1 rounded-lg border border-[#C9DCFE] bg-white hover:bg-[#EEF4FF] text-[#1B4CB8] text-xs font-semibold shadow-2xs transition cursor-pointer"
                                                            title="Buat atau perbarui link undangan aktivasi akun">
                                                        {{ $pendingUrl ? 'Perbarui Link' : ($operator->hasClaimedInvitePassword() ? 'Reset Link' : 'Buat Link') }}
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                        <a href="{{ route('admin.operators.edit', $operator) }}"
                                           class="px-2.5 py-1 rounded-lg border border-[#C9DCFE] bg-white hover:bg-[#F5F8FE] text-slate-700 text-xs font-semibold shadow-2xs transition"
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
                                        @unless ($operator->isMasterManaged())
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
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View (< lg) -->
            <div class="lg:hidden divide-y divide-[#EDF2FC]">
                @foreach ($operators as $operator)
                    <div class="p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-[#051847] text-white font-bold flex items-center justify-center text-xs shrink-0">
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

                        <div class="bg-[#F5F8FE] rounded-xl p-3 text-xs space-y-1.5 border border-[#DCE5F6]">
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Sekolah:</span>
                                <span class="font-medium text-slate-900 text-right">{{ $operator->effectiveSchoolName() }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">NPSN:</span>
                                <span class="text-slate-700">{{ $operator->npsn ?: '-' }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-slate-500">Dokumen Prediksi:</span>
                                <a href="{{ route('admin.monitoring.index', ['operator_id' => $operator->id]) }}" class="font-semibold text-[#2563EB]">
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

                            <div class="flex flex-wrap items-center gap-1.5">
                                @php
                                    $mobilePendingUrl = $operator->pendingInvitation?->claimUrl();
                                    $mobilePendingPayload = $operator->pendingInvitation?->whatsappMessage() ?? $mobilePendingUrl;
                                @endphp
                                @if ($ssoEnabled && $operator->is_active)
                                    <button type="button"
                                            @click="copyText({{ \Illuminate\Support\Js::from("Halo {$operator->name},\nAnda telah ditugaskan sebagai Operator Akreditasi unit *{$operator->effectiveSchoolName()}* pada portal *SIAKRE Yayasan Putra Harapan*.\n\nSilakan buka portal SIAKRE berikut lalu klik *Masuk melalui SSO Portal Yayasan* menggunakan akun & kata sandi SSO Yayasan Anda:\n" . route('login')) }}, 'mob-' + {{ $operator->id }})"
                                            class="px-2.5 py-1 rounded-lg border border-[#C9DCFE] bg-[#EEF4FF] text-[#1B4CB8] font-bold text-xs shadow-2xs cursor-pointer">
                                        <span x-text="copiedKey === 'mob-' + {{ $operator->id }} ? 'Tersalin!' : 'Salin Info SSO'"></span>
                                    </button>
                                @else
                                    @if ($mobilePendingUrl)
                                        <button type="button"
                                                @click="copyText({{ \Illuminate\Support\Js::from($mobilePendingPayload) }}, 'mob-' + {{ $operator->id }})"
                                                class="px-2.5 py-1 rounded-lg border border-[#C9DCFE] bg-[#EEF4FF] text-[#1B4CB8] font-bold text-xs shadow-2xs cursor-pointer">
                                            <span x-text="copiedKey === 'mob-' + {{ $operator->id }} ? 'Tersalin!' : 'Salin Link Undangan'"></span>
                                        </button>
                                    @endif
                                    @if ($operator->is_active)
                                        <form method="POST" action="{{ route('admin.operators.invite', $operator) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-[#C9DCFE] bg-white text-[#1B4CB8] font-semibold text-xs shadow-2xs cursor-pointer">
                                                {{ $mobilePendingUrl ? 'Perbarui Link' : 'Link Undangan' }}
                                            </button>
                                        </form>
                                    @endif
                                @endif
                                <a href="{{ route('admin.operators.edit', $operator) }}"
                                   class="px-2.5 py-1 rounded-lg border border-[#C9DCFE] bg-white hover:bg-[#F5F8FE] text-slate-700 font-semibold text-xs shadow-2xs">
                                    Edit
                                </a>
                                <form method="POST"
                                      action="{{ route('admin.operators.destroy', [$operator, 'revoke_only' => 1]) }}"
                                      data-confirm="Cabut akses SISPENA/SIAKRE dari {{ $operator->name }}?"
                                      data-confirm-title="Cabut Akses SISPENA"
                                      data-confirm-button="Ya, Cabut Akses"
                                      data-confirm-variant="warning">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-amber-200 bg-amber-50 text-amber-700 font-semibold text-xs cursor-pointer">
                                        Cabut
                                    </button>
                                </form>
                                @unless ($operator->isMasterManaged())
                                    <form method="POST"
                                          action="{{ route('admin.operators.destroy', $operator) }}"
                                          data-confirm="Hapus permanen akun operator {{ $operator->name }}?"
                                          data-confirm-title="Hapus Akun Operator"
                                          data-confirm-button="Ya, Hapus"
                                          data-confirm-variant="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 text-rose-600 font-semibold text-xs cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($operators->hasPages())
                <div class="px-6 py-3 border-t border-[#DCE5F6] bg-[#F5F8FE]">
                    {{ $operators->links() }}
                </div>
            @endif
        @endif
    </div>

    <!-- Modal Penugasan & Undangan Tim / Rotasi PIC SISPENA -->
    <div x-show="showHandoverModal"
         x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         style="display: none;">
        <div @click.outside="showHandoverModal = false"
             class="w-full max-w-xl max-h-[90vh] flex flex-col bg-white rounded-2xl shadow-xl border border-[#DCE5F6] overflow-hidden">
            <div class="px-6 py-4 bg-[#F5F8FE] border-b border-[#DCE5F6] flex items-center justify-between shrink-0">
                <div>
                    <h3 class="font-extrabold tracking-tight text-lg font-bold text-[#051847]"
                        x-text="assignmentAction === 'add' ? 'Undang / Tambah Operator Tim Unit' : 'Ganti PJ & Serah Terima Unit'"></h3>
                    <p class="text-xs text-slate-500" x-text="'Unit Sekolah: ' + (handoverUnitName || 'Pilih Unit')"></p>
                </div>
                <button type="button" @click="showHandoverModal = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-[#DCE5F6] transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.operators.handover') }}" class="p-6 space-y-4 overflow-y-auto">
                @csrf
                <input type="hidden" name="school_unit_id" :value="handoverUnitId">
                <input type="hidden" name="assignment_action" :value="assignmentAction">

                <!-- Action Mode Switch: Tambah Tim vs Rotasi -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <button type="button"
                            @click="assignmentAction = 'add'"
                            :class="assignmentAction === 'add' ? 'bg-[#2563EB] text-white border-[#2563EB] shadow-2xs font-bold' : 'bg-[#F5F8FE] text-slate-700 border-[#DCE5F6] hover:bg-[#EEF4FF] font-semibold'"
                            class="py-2 px-3 rounded-xl border text-xs transition cursor-pointer text-left">
                        <span class="block">+ Tambah Tim (&gt;1 Operator)</span>
                        <span class="block text-[10px] opacity-85 font-normal">Operator yang sudah aktif tetap bertugas</span>
                    </button>
                    <button type="button"
                            @click="assignmentAction = 'replace'"
                            :class="assignmentAction === 'replace' ? 'bg-[#051847] text-white border-[#051847] shadow-2xs font-bold' : 'bg-[#F5F8FE] text-slate-700 border-[#DCE5F6] hover:bg-[#EEF4FF] font-semibold'"
                            class="py-2 px-3 rounded-xl border text-xs transition cursor-pointer text-left">
                        <span class="block">Ganti PJ / Serah Terima Penuh</span>
                        <span class="block text-[10px] opacity-85 font-normal">Cabut seluruh operator lama unit ini</span>
                    </button>
                </div>

                @if ($mdmEnabled ?? false)
                    <div class="flex gap-2">
                        <button type="button"
                                @click="handoverMode = 'mdm'"
                                :class="handoverMode === 'mdm' ? 'bg-[#051847] text-white font-semibold' : 'bg-[#F5F8FE] text-slate-700 hover:bg-[#EEF4FF] border border-[#DCE5F6]'"
                                class="flex-1 py-2 px-3 rounded-xl text-xs transition cursor-pointer">
                            Pilih dari Master Data (MDM)
                        </button>
                        <button type="button"
                                @click="handoverMode = 'existing'"
                                :class="handoverMode === 'existing' ? 'bg-[#051847] text-white font-semibold' : 'bg-[#F5F8FE] text-slate-700 hover:bg-[#EEF4FF] border border-[#DCE5F6]'"
                                class="flex-1 py-2 px-3 rounded-xl text-xs transition cursor-pointer">
                            Pegawai Sudah Tersinkron
                        </button>
                    </div>
                @else
                    <div class="flex gap-2">
                        <button type="button"
                                @click="handoverMode = 'existing'"
                                :class="handoverMode === 'existing' ? 'bg-[#051847] text-white font-semibold' : 'bg-[#F5F8FE] text-slate-700 hover:bg-[#EEF4FF] border border-[#DCE5F6]'"
                                class="flex-1 py-2 px-3 rounded-xl text-xs transition cursor-pointer">
                            Pilih Akun Pusat Yayasan
                        </button>
                        <button type="button"
                                @click="handoverMode = 'new'"
                                :class="handoverMode === 'new' ? 'bg-[#051847] text-white font-semibold' : 'bg-[#F5F8FE] text-slate-700 hover:bg-[#EEF4FF] border border-[#DCE5F6]'"
                                class="flex-1 py-2 px-3 rounded-xl text-xs transition cursor-pointer">
                            Daftarkan Guru Pengganti Baru
                        </button>
                    </div>
                @endif
                <input type="hidden" name="handover_mode" :value="handoverMode">

                @if ($mdmEnabled ?? false)
                    <div x-show="handoverMode === 'mdm'" class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Guru / Staf Aktif dari Master Data Yayasan *</label>
                            <x-admin.employee-picker
                                name="master_user_id"
                                :items="$mdmEmployees ?? []"
                                :selected="old('master_user_id')"
                                placeholder="Cari atau pilih pegawai Master Data Yayasan..."
                                disabled-expr="handoverMode !== 'mdm'" />
                            @error('master_user_id')
                                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-[11px] text-slate-500 mt-1.5">
                                Akun belum terdaftar? Tambahkan pegawai terlebih dahulu di
                                <a href="{{ $mdmBaseUrl ?? 'https://mdm.putraharapan.my.id' }}/users" target="_blank" rel="noopener" class="font-semibold text-[#2563EB] hover:underline">
                                    Master Data Yayasan &rarr;
                                </a>
                            </p>
                        </div>
                    </div>
                @endif

                <div x-show="handoverMode === 'existing'" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Guru / Staf dari Database Yayasan *</label>
                        @php
                            $yayasanPickerItems = $yayasanUsers->map(static fn ($yUser): array => [
                                'id' => $yUser->id,
                                'name' => $yUser->name,
                                'email' => $yUser->email,
                                'role_label' => $yUser->master_role ?? $yUser->role->label(),
                                'unit_code' => $yUser->schoolUnit?->displayCode()
                                    ?? ($yUser->jenjang?->label()
                                        ?? (stripos((string) $yUser->school_name, 'boarding') !== false ? 'BOARDING' : '')),
                                'unit_label' => $yUser->effectiveSchoolName(),
                            ])->all();
                        @endphp
                        <x-admin.employee-picker
                            name="existing_user_id"
                            :items="$yayasanPickerItems"
                            :selected="old('existing_user_id')"
                            placeholder="Cari atau pilih pegawai tersinkron..."
                            disabled-expr="handoverMode !== 'existing'" />
                        @error('existing_user_id')
                            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @unless ($mdmEnabled ?? false)
                    <div x-show="handoverMode === 'new'" class="space-y-3" style="display: none;">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Guru Pengganti *</label>
                            <input type="text" name="name" :disabled="handoverMode !== 'new'" value="{{ old('name') }}"
                                   placeholder="Contoh: Sri Wahyuni, S.Pd"
                                   class="w-full px-3 py-2 rounded-lg border border-[#C9DCFE] text-xs focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10">
                            @error('name') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                                <input type="email" name="email" :disabled="handoverMode !== 'new'" value="{{ old('email') }}"
                                       placeholder="guru.sd@putraharapan.sch.id"
                                       class="w-full px-3 py-2 rounded-lg border border-[#C9DCFE] text-xs focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10">
                                @error('email') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Awal *</label>
                                <input type="password" name="password" :disabled="handoverMode !== 'new'"
                                       placeholder="Minimal 8 karakter"
                                       class="w-full px-3 py-2 rounded-lg border border-[#C9DCFE] text-xs focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10">
                                @error('password') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                @endunless

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">ID Akun SISPENA (Opsional)</label>
                        <input type="text" name="sispena_account" value="{{ old('sispena_account') }}"
                               placeholder="Contoh: SISPENA-20201002"
                               class="w-full px-3 py-2 rounded-lg border border-[#C9DCFE] text-xs focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Serah Terima (Opsional)</label>
                        <input type="text" name="notes" value="{{ old('notes') }}"
                               placeholder="SK Pengangkatan Operator 2026"
                               class="w-full px-3 py-2 rounded-lg border border-[#C9DCFE] text-xs focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#2563EB]/10">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-[#DCE5F6]">
                    <button type="button" @click="showHandoverModal = false"
                            class="px-4 py-2 rounded-xl border border-[#C9DCFE] bg-white hover:bg-[#F5F8FE] text-slate-700 text-xs font-semibold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-[#051847] hover:bg-[#1B4CB8] text-white text-xs font-semibold shadow-2xs cursor-pointer">
                        <span x-text="assignmentAction === 'add' ? 'Undang &amp; Tambahkan ke Tim Unit' : 'Simpan Ganti PJ &amp; Teruskan Data'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
