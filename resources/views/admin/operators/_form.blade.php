@php
    $isEdit = isset($operator);
    $isMdmMode = ($mdmEnabled ?? false) || ($isEdit && $operator->isMasterManaged());
    $unitByJenjang = isset($schoolUnits) ? $schoolUnits->keyBy(static fn ($u): string => $u->jenjang->value) : collect();
@endphp

<div class="space-y-6">
    @if ($isMdmMode && ! $isEdit)
        <!-- Select Employee Directly from Master Data Yayasan -->
        <div class="p-4 rounded-xl bg-[#EEF4FF]/70 border border-[#C9DCFE] space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label for="master_user_id" class="block text-xs font-bold text-[#051847]">
                    Pilih Guru / Pegawai dari Master Data Yayasan <span class="text-rose-500">*</span>
                </label>
                <a href="{{ ($mdmBaseUrl ?? 'https://mdm.putraharapan.my.id') . '/users' }}"
                   target="_blank"
                   rel="noopener"
                   class="text-[11px] font-semibold text-[#2563EB] hover:underline">
                    Tambah Pegawai di MDM &rarr;
                </a>
            </div>

            <x-admin.employee-picker
                name="master_user_id"
                :items="$mdmEmployees ?? []"
                :selected="old('master_user_id')"
                placeholder="Cari nama, jabatan, email, atau unit pegawai MDM..."
                :required="true" />

            @error('master_user_id')
                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
            @enderror

            <p class="text-[11px] text-slate-600 leading-relaxed">
                SIAKRE tidak mewajibkan Admin membuatkan kata sandi. Setelah disimpan, sistem langsung menerbitkan <strong>Tautan Undangan Aktivasi</strong> agar guru/pegawai yang dipilih dapat membuat kata sandinya sendiri.
            </p>
        </div>

        <!-- Multi-Operator Assignment Mode -->
        <div class="p-4 rounded-xl bg-white border border-[#DCE5F6] space-y-2.5">
            <label class="block text-xs font-bold text-[#051847]">
                Pola Penugasan Unit (Mendukung &gt;1 Operator per Jenjang)
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-[#C9DCFE] bg-[#F5F8FE]/70 cursor-pointer hover:bg-[#EEF4FF] has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#EEF4FF] has-[:checked]:ring-1 has-[:checked]:ring-[#2563EB] transition">
                    <input type="radio"
                           name="assignment_action"
                           value="add"
                           class="mt-0.5 text-[#2563EB] focus:ring-[#2563EB]"
                           @checked(old('assignment_action', 'add') === 'add')>
                    <span class="text-xs">
                        <strong class="block text-[#051847]">Tambah Anggota Tim Unit</strong>
                        <span class="text-[11px] text-slate-500">Operator yang sudah aktif tetap dipertahankan (bisa &gt;1 orang per jenjang).</span>
                    </span>
                </label>

                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-[#DCE5F6] bg-white cursor-pointer hover:bg-[#F5F8FE] has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#EEF4FF] has-[:checked]:ring-1 has-[:checked]:ring-[#2563EB] transition">
                    <input type="radio"
                           name="assignment_action"
                           value="replace"
                           class="mt-0.5 text-[#2563EB] focus:ring-[#2563EB]"
                           @checked(old('assignment_action') === 'replace')>
                    <span class="text-xs">
                        <strong class="block text-[#051847]">Ganti PJ Lama / Serah Terima</strong>
                        <span class="text-[11px] text-slate-500">Cabut seluruh operator lama di unit tujuan dan alihkan ke pegawai ini.</span>
                    </span>
                </label>
            </div>
        </div>
    @elseif ($isMdmMode && $isEdit)
        <!-- Read-Only Master Data Identity Card -->
        <div class="p-4 rounded-xl bg-[#EEF4FF]/70 border border-[#C9DCFE] space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold text-[#051847]">Identitas Terpusat (Master Data Yayasan)</span>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-[#1B4CB8] border border-[#C9DCFE]">
                    Read-Only dari MDM
                </span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs pt-1">
                <div>
                    <span class="text-slate-500 block">Nama Lengkap</span>
                    <strong class="text-[#051847]">{{ $operator->name }}</strong>
                </div>
                <div>
                    <span class="text-slate-500 block">Email Login</span>
                    <strong class="text-[#051847]">{{ $operator->email }}</strong>
                </div>
                <div>
                    <span class="text-slate-500 block">Peran di MDM</span>
                    <strong class="text-[#051847] uppercase">{{ $operator->master_role ?? 'Operator' }}</strong>
                </div>
            </div>
        </div>
    @endif

    <!-- Jenjang Pendidikan / Unit Sekolah -->
    <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <label class="block text-xs font-semibold text-slate-700">
                Pilih Unit Sekolah / Jenjang <span class="text-rose-500">*</span>
            </label>
            <span class="text-[11px] text-slate-500">
                PAUD: <strong>TPA, PAUD, TK</strong> &bull; DASMEN: <strong>SD, SMP, SMA</strong>
            </span>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach ($jenjangOptions as $jenjang)
                @php
                    $scope = $jenjang->regulationScope();
                    $unitObj = $unitByJenjang->get($jenjang->value);
                    $unitCodeDisplay = $unitObj?->displayCode() ?: $jenjang->label();
                    $unitNameDisplay = $unitObj?->displayName() ?: $jenjang->displayUnitName();
                @endphp
                <label class="relative flex flex-col items-center justify-between p-3 rounded-xl border cursor-pointer transition text-center hover:bg-[#F5F8FE] has-[:checked]:border-[#2563EB] has-[:checked]:bg-[#EEF4FF] has-[:checked]:ring-1 has-[:checked]:ring-[#2563EB] border-[#DCE5F6]">
                    <input type="radio"
                           name="jenjang"
                           value="{{ $jenjang->value }}"
                           class="sr-only"
                           @checked(old('jenjang', $isEdit ? $operator->jenjang?->value : null) === $jenjang->value)>
                    <span class="px-1.5 py-0.2 rounded text-[9px] font-semibold uppercase border {{ $scope->badgeClasses() }}">
                        {{ $scope->label() }}
                    </span>
                    <span class="font-bold text-sm text-slate-900 mt-1.5">{{ $unitCodeDisplay }}</span>
                    <span class="text-[10px] text-slate-500 mt-0.5 line-clamp-1">{{ $unitNameDisplay }}</span>
                </label>
            @endforeach
        </div>
        @error('jenjang')
            <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
        @enderror
    </div>

    @unless ($isMdmMode)
        <!-- Legacy Local User Fields (Active only when MDM_ENABLED=false / offline testing) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Nama Lengkap Operator <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="name"
                       id="name"
                       value="{{ old('name', $isEdit ? $operator->name : '') }}"
                       required
                       placeholder="Contoh: Budi Santoso, S.Pd"
                       class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                @error('name')
                    <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Alamat Email Login <span class="text-rose-500">*</span>
                </label>
                <input type="email"
                       name="email"
                       id="email"
                       value="{{ old('email', $isEdit ? $operator->email : '') }}"
                       required
                       placeholder="operator.sd@putraharapan.sch.id"
                       class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                @error('email')
                    <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="school_name" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Nama Satuan Pendidikan <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="school_name"
                       id="school_name"
                       value="{{ old('school_name', $isEdit ? $operator->school_name : '') }}"
                       required
                       placeholder="Contoh: SD Putra Harapan"
                       class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                @error('school_name')
                    <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Nomor Kontak / WhatsApp
                </label>
                <input type="text"
                       name="phone"
                       id="phone"
                       value="{{ old('phone', $isEdit ? $operator->phone : '') }}"
                       placeholder="081234567890"
                       class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                @error('phone')
                    <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>
    @endunless

    <!-- NPSN & ID Akun SISPENA -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="npsn" class="block text-xs font-semibold text-slate-700 mb-1.5">
                NPSN Sekolah (Opsional)
            </label>
            <input type="text"
                   name="npsn"
                   id="npsn"
                   value="{{ old('npsn', $isEdit ? ($operator->schoolUnit?->npsn ?: $operator->npsn) : '') }}"
                   placeholder="Contoh: 20201002"
                   class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
            @error('npsn')
                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="sispena_account" class="block text-xs font-semibold text-slate-700 mb-1.5">
                ID / Kode Akun SISPENA (Opsional)
            </label>
            <input type="text"
                   name="sispena_account"
                   id="sispena_account"
                   value="{{ old('sispena_account', $isEdit ? $operator->activeOperatorAssignment?->sispena_account : '') }}"
                   placeholder="Contoh: SISPENA-20201002"
                   class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
            @error('sispena_account')
                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    @unless ($isMdmMode)
        <!-- Kata Sandi (Offline/Test Local Mode Only) -->
        <div class="pt-4 border-t border-slate-200">
            @if ($isEdit)
                <p class="text-xs font-semibold text-slate-900 mb-0.5">Reset Kata Sandi (Opsional)</p>
                <p class="text-xs text-slate-400 mb-3">Biarkan kosong jika kata sandi tidak ingin diubah.</p>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        {{ $isEdit ? 'Kata Sandi Baru' : 'Kata Sandi' }} @unless($isEdit)<span class="text-rose-500">*</span>@endunless
                    </label>
                    <input type="password"
                           name="password"
                           id="password"
                           @unless($isEdit) required @endunless
                           placeholder="{{ $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                    @error('password')
                        <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Konfirmasi Kata Sandi @unless($isEdit)<span class="text-rose-500">*</span>@endunless
                    </label>
                    <input type="password"
                           name="password_confirmation"
                           id="password_confirmation"
                           @unless($isEdit) required @endunless
                           placeholder="Ulangi kata sandi"
                           class="w-full px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-3 focus:ring-[#C9DCFE] transition">
                </div>
            </div>
        </div>
    @endunless

    <!-- Status Aktif -->
    <div class="p-3.5 rounded-xl bg-[#EEF4FF]/60 border border-[#C9DCFE]">
        <label class="inline-flex items-center gap-2.5 cursor-pointer">
            <input type="checkbox"
                   name="is_active"
                   value="1"
                   class="w-4 h-4 rounded text-[#2563EB] focus:ring-[#2563EB] border-[#B2CCFD]"
                   @checked(old('is_active', $isEdit ? $operator->is_active : true))>
            <span class="text-xs font-semibold text-[#051847]">Aktifkan akses operator ini di portal SIAKRE</span>
        </label>
    </div>

    <!-- Action Buttons -->
    <div class="pt-4 border-t border-[#DCE5F6] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
        <a href="{{ route('admin.operators.index') }}"
           class="w-full sm:w-auto text-center px-4 py-2 rounded-xl border border-[#DCE5F6] text-slate-700 hover:bg-[#F5F8FE] font-semibold text-xs transition">
            Batal
        </a>
        <button type="submit"
                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs shadow-sm shadow-[#2563EB]/25 transition cursor-pointer">
            @if ($isEdit)
                {{ $isMdmMode ? 'Simpan Penugasan Unit' : 'Simpan Perubahan Akun' }}
            @else
                {{ $isMdmMode ? 'Undang & Tugaskan Operator' : 'Buat Akun Operator' }}
            @endif
        </button>
    </div>
</div>
