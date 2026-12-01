@php
    $isEdit = isset($regulation);
    $rules = $isEdit ? ($regulation->scoring_rules ?? []) : [];
@endphp

<div class="space-y-5">
    <!-- Judul Peraturan -->
    <div>
        <label for="title" class="block text-xs font-semibold text-slate-700 mb-1">
            Judul Peraturan / Pedoman Penilaian <span class="text-rose-500">*</span>
        </label>
        <input type="text"
               name="title"
               id="title"
               value="{{ old('title', $isEdit ? $regulation->title : '') }}"
               required
               placeholder="Contoh: Instrumen Akreditasi Satuan Pendidikan Tahun 2025"
               class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-slate-400">
        @error('title')
            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <!-- Nomor & Tahun -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <div class="sm:col-span-2">
            <label for="regulation_number" class="block text-xs font-semibold text-slate-700 mb-1">
                Nomor Peraturan / SK
            </label>
            <input type="text"
                   name="regulation_number"
                   id="regulation_number"
                   value="{{ old('regulation_number', $isEdit ? $regulation->regulation_number : '') }}"
                   placeholder="Contoh: Kepmendikbudristek No. 246/O/2024"
                   class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-slate-400">
            @error('regulation_number')
                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="year" class="block text-xs font-semibold text-slate-700 mb-1">
                Tahun <span class="text-rose-500">*</span>
            </label>
            <input type="number"
                   name="year"
                   id="year"
                   value="{{ old('year', $isEdit ? $regulation->year : date('Y')) }}"
                   min="2000"
                   max="{{ date('Y') + 2 }}"
                   required
                   class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm font-mono focus:outline-none focus:ring-2 focus:ring-slate-400">
            @error('year')
                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Target Jenjang & Kategori -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
            <label for="jenjang" class="block text-xs font-semibold text-slate-700 mb-1">
                Target Jenjang Pendidikan <span class="text-rose-500">*</span>
            </label>
            <select name="jenjang"
                    id="jenjang"
                    required
                    class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-400">
                @foreach ($scopeOptions as $scope)
                    <option value="{{ $scope->value }}" @selected(old('jenjang', $isEdit ? $regulation->jenjang : 'paud') === $scope->value)>
                        {{ $scope->fullDescription() }}
                    </option>
                @endforeach
            </select>
            @error('jenjang')
                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category" class="block text-xs font-semibold text-slate-700 mb-1">
                Kategori Standar / Fokus Aturan
            </label>
            <input type="text"
                   name="category"
                   id="category"
                   value="{{ old('category', $isEdit ? $regulation->category : '') }}"
                   placeholder="Contoh: Pedoman Utama / Standar Penilaian"
                   class="w-full px-3 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-slate-400">
            @error('category')
                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Ambang Batas Prediksi Akreditasi -->
    <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-3">
        <div>
            <p class="text-xs font-bold text-slate-800 uppercase tracking-wider">Patokan Ambang Nilai Prediksi Akreditasi (SAW)</p>
            <p class="text-[11px] text-slate-500 mt-0.5">Menentukan batas minimal skor preferensi (0&ndash;100) untuk peringkat A (Unggul), B (Baik), C (Cukup Baik), serta &lt; Min. C untuk Tidak Terakreditasi (TT).</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label for="grade_a_min" class="block text-xs font-semibold text-emerald-800 mb-1">Min. Peringkat A (Unggul)</label>
                <input type="number"
                       step="0.5"
                       name="grade_a_min"
                       id="grade_a_min"
                       value="{{ old('grade_a_min', $rules['grade_a_min'] ?? 91) }}"
                       class="w-full px-3 py-1.5 rounded-lg border border-emerald-300 bg-white text-xs sm:text-sm font-bold text-emerald-800 font-mono">
            </div>

            <div>
                <label for="grade_b_min" class="block text-xs font-semibold text-blue-800 mb-1">Min. Peringkat B (Baik)</label>
                <input type="number"
                       step="0.5"
                       name="grade_b_min"
                       id="grade_b_min"
                       value="{{ old('grade_b_min', $rules['grade_b_min'] ?? 81) }}"
                       class="w-full px-3 py-1.5 rounded-lg border border-blue-300 bg-white text-xs sm:text-sm font-bold text-blue-800 font-mono">
            </div>

            <div>
                <label for="grade_c_min" class="block text-xs font-semibold text-amber-800 mb-1">Min. Peringkat C (Cukup Baik)</label>
                <input type="number"
                       step="0.5"
                       name="grade_c_min"
                       id="grade_c_min"
                       value="{{ old('grade_c_min', $rules['grade_c_min'] ?? 71) }}"
                       class="w-full px-3 py-1.5 rounded-lg border border-amber-300 bg-white text-xs sm:text-sm font-bold text-amber-800 font-mono">
            </div>
        </div>
    </div>

    <!-- Deskripsi -->
    <div>
        <label for="description" class="block text-xs font-semibold text-slate-700 mb-1">
            Ringkasan Pedoman Penilaian
        </label>
        <textarea name="description"
                  id="description"
                  rows="3"
                  placeholder="Jelaskan secara singkat aturan pembobotan, poin penting, atau catatan penggunaan peraturan ini..."
                  class="w-full p-2.5 rounded-lg border border-slate-300 text-xs focus:outline-none focus:ring-2 focus:ring-slate-400">{{ old('description', $isEdit ? $regulation->description : '') }}</textarea>
        @error('description')
            <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <!-- Upload File (Hanya untuk mode Upload Dokumen) -->
    @if (! $isEdit || $regulation->input_mode === 'upload')
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                File Dokumen Peraturan @unless($isEdit)<span class="text-rose-500">*</span>@endunless
            </label>

            @if ($isEdit && $regulation->file_path)
                <div class="p-3 bg-slate-50 rounded-lg mb-2.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs border border-slate-200">
                    <span class="text-slate-600 font-medium truncate">
                        File aktif: <strong class="text-slate-900">{{ $regulation->file_name }}</strong> ({{ $regulation->formatted_file_size }})
                    </span>
                    <button type="button"
                            @click="$dispatch('open-file-preview', {{ \Illuminate\Support\Js::from([
                                'url' => route('admin.regulations.preview', $regulation),
                                'downloadUrl' => route('admin.regulations.download', $regulation),
                                'name' => $regulation->file_name,
                                'extension' => strtolower($regulation->file_extension ?? pathinfo($regulation->file_name, PATHINFO_EXTENSION)),
                            ]) }})"
                            class="inline-flex items-center gap-1 text-slate-700 hover:text-slate-900 font-semibold hover:underline shrink-0 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <span>Pratinjau File Saat Ini</span>
                    </button>
                </div>
            @endif

            <x-shared.file-dropzone
                input-id="file"
                name="file"
                accept=".pdf,.doc,.docx,.txt"
                :required="!$isEdit"
                :title="$isEdit ? 'Klik atau seret file baru ke sini jika ingin mengganti berkas' : 'Pilih file dari perangkat atau seret berkas ke sini'"
                :button-label="$isEdit ? 'Pilih Berkas Pengganti' : 'Pilih File dari Perangkat'"
                subtitle="Format: PDF, DOC, DOCX, atau TXT (Maksimal 20 MB)"
                :ready-title="$isEdit ? 'File pengganti siap disimpan' : 'File dokumen siap dikirim'" />
            @error('file')
                <p class="text-xs text-rose-500 mt-1">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <!-- Buttons -->
    <div class="pt-4 border-t border-[#DCE5F6] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
        <a href="{{ route('admin.regulations.index') }}"
           class="w-full sm:w-auto text-center px-4 py-2 rounded-xl border border-[#DCE5F6] text-[#051847] hover:bg-[#F5F8FE] font-semibold text-xs sm:text-sm transition shadow-2xs">
            Batal
        </a>
        <button type="submit"
                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#1B4CB8] to-[#2563EB] hover:from-[#0F327F] hover:to-[#1B4CB8] text-white font-bold text-xs sm:text-sm shadow-sm shadow-[#2563EB]/25 transition cursor-pointer">
            {{ $isEdit ? 'Simpan & Lanjut ke Review' : 'Simpan Peraturan' }}
        </button>
    </div>
</div>
