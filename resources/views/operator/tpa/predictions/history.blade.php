@extends('layouts.operator')

@section('title', 'Riwayat & Hasil Simulasi')
@section('page_title', 'Riwayat & Hasil')

@php
    $opUnit = $operator->resolvedSchoolUnit();
    $opJenjang = $opUnit?->jenjang ?? $operator->jenjang ?? \App\Enums\Jenjang::Sd;
    $opTheme = $opJenjang->themeColors();
    $isArchiveView = ($view ?? 'aktif') === 'arsip';
@endphp

@section('content')
<div class="space-y-6"
     x-data="{
        modalOpen: false,
        stage: 'choice',
        canGoBack: true,
        selectedTitle: '',
        archiveUrl: '',
        destroyUrl: '',

        openManageModal(payload) {
            this.selectedTitle = payload.title || '';
            this.archiveUrl = payload.archiveUrl || '';
            this.destroyUrl = payload.destroyUrl || '';
            this.stage = payload.initialStage || 'choice';
            this.canGoBack = this.stage === 'choice';
            this.modalOpen = true;
        },

        goToPermanentDeleteAlert() {
            this.stage = 'confirm_delete';
        },

        goBackOrClose() {
            if (this.stage === 'confirm_delete' && this.canGoBack) {
                this.stage = 'choice';
                return;
            }
            this.closeModal();
        },

        closeModal() {
            this.modalOpen = false;
        },

        submitArchive() {
            if (this.archiveUrl && this.$refs.archiveForm) {
                this.$refs.archiveForm.submit();
            }
        },

        submitPermanentDelete() {
            if (this.destroyUrl && this.$refs.deleteForm) {
                this.$refs.deleteForm.submit();
            }
        }
     }"
     @keydown.escape.window="if (modalOpen) { closeModal(); }">

    <x-operator.page-header
        title="Riwayat & Hasil Simulasi"
        subtitle="Tampilkan hanya simulasi aktif yang masih dipakai, atau kelola arsip simulasi kapan saja."
        badge="{{ $isArchiveView ? ($archivedCount ?? 0).' Diarsipkan' : ($activeCount ?? $predictions->total()).' Aktif' }}">
        <x-slot:actions>
            <a href="{{ route('operator.predictions.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-white font-bold text-xs sm:text-sm shadow-sm transition hover:opacity-95"
               style="background-color: {{ $opTheme['primary'] }};">
                <span>+ Buat Simulasi Baru</span>
            </a>
        </x-slot:actions>
    </x-operator.page-header>

    <!-- View Tabs: Riwayat Aktif vs Arsip Simulasi -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex items-center gap-1.5 p-1.5 rounded-2xl bg-white border shadow-2xs"
             style="border-color: {{ $opTheme['soft_border'] }};">
            <a href="{{ route('operator.predictions.history') }}"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 {{ !$isArchiveView ? 'text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50' }}"
               style="{{ !$isArchiveView ? 'background-color: '.$opTheme['primary'].';' : '' }}">
                <span>Riwayat Aktif</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ !$isArchiveView ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $activeCount ?? 0 }}
                </span>
            </a>
            <a href="{{ route('operator.predictions.history', ['view' => 'arsip']) }}"
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 {{ $isArchiveView ? 'text-white shadow-xs' : 'text-slate-600 hover:bg-slate-50' }}"
               style="{{ $isArchiveView ? 'background-color: '.$opTheme['dark'].';' : '' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                </svg>
                <span>Arsip Simulasi</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $isArchiveView ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $archivedCount ?? 0 }}
                </span>
            </a>
        </div>

        <p class="text-xs text-slate-500">
            @if ($isArchiveView)
                Simulasi di arsip dapat dipulihkan kembali ke Riwayat Aktif kapan saja.
            @else
                Hanya menampilkan simulasi yang masih aktif dipakai.
            @endif
        </p>
    </div>

    <div class="thunderbird-card overflow-hidden">
        @if ($predictions->isEmpty())
            <div class="p-10 text-center space-y-3">
                @if ($isArchiveView)
                    <h3 class="text-base font-bold text-slate-900">Belum Ada Simulasi yang Diarsipkan</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                        Saat Anda memilih &ldquo;Arsipkan&rdquo; pada riwayat simulasi, datanya akan tersimpan aman di sini dan bisa dipulihkan lagi kapan saja.
                    </p>
                    <div class="pt-1">
                        <a href="{{ route('operator.predictions.history') }}"
                           class="inline-flex items-center px-4 py-2 rounded-xl text-white text-xs font-bold"
                           style="background-color: {{ $opTheme['primary'] }};">
                            &larr; Kembali ke Riwayat Aktif
                        </a>
                    </div>
                @else
                    <h3 class="text-base font-bold text-slate-900">Belum Ada Riwayat Simulasi Aktif</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                        @if (($archivedCount ?? 0) > 0)
                            Semua simulasi sebelumnya sedang tersimpan di Arsip ({{ $archivedCount }} simulasi). Anda bisa memulihkannya atau membuat simulasi baru.
                        @else
                            Mulai simulasi pertama untuk menghitung nilai akreditasi sekolah Anda.
                        @endif
                    </p>
                    <div class="pt-1 flex flex-wrap items-center justify-center gap-2">
                        <a href="{{ route('operator.predictions.index') }}"
                           class="inline-flex items-center px-4 py-2 rounded-xl text-white text-xs font-bold"
                           style="background-color: {{ $opTheme['primary'] }};">
                            Mulai Sekarang &rarr;
                        </a>
                        @if (($archivedCount ?? 0) > 0)
                            <a href="{{ route('operator.predictions.history', ['view' => 'arsip']) }}"
                               class="op-hover-border inline-flex items-center px-4 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold">
                                Buka Arsip ({{ $archivedCount }})
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($predictions as $pred)
                    @php
                        $syncBadge = $pred->adminSyncBadge();
                        $isOutdatedDraft = $pred->isOutdatedDraft($activeRegulation ?? null, array_key_exists('activeRegulation', get_defined_vars()));
                        $modalPayload = \Illuminate\Support\Js::from([
                            'title' => $pred->title,
                            'archiveUrl' => route('operator.predictions.archive', $pred),
                            'destroyUrl' => route('operator.predictions.destroy', $pred),
                            'initialStage' => ($isArchiveView || $isOutdatedDraft) ? 'confirm_delete' : 'choice',
                        ]);
                    @endphp
                    <div class="{{ $isOutdatedDraft ? 'bg-rose-50/70' : 'op-hover-row' }} p-5 transition flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($pred->status === 'calculated')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $pred->gradeBadgeClasses() }}">
                                        {{ $pred->predicted_grade }} ({{ round((float) $pred->final_score) }})
                                    </span>
                                @elseif ($isOutdatedDraft)
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-rose-600 text-white">
                                        Draft Pedoman Lama &bull; Wajib Diganti
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                          style="background-color: {{ $opTheme['light'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }}; border-color: {{ $opTheme['soft_border'] }};">
                                        Draft Belum Selesai
                                    </span>
                                @endif

                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $syncBadge['classes'] }}">
                                    {{ $syncBadge['label'] }}
                                </span>

                                @if ($pred->isArchived())
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        Diarsipkan
                                    </span>
                                @endif

                                <span class="text-xs text-slate-400">
                                    {{ ($pred->isArchived() && $pred->archived_at ? $pred->archived_at : $pred->updated_at)->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>

                            <div>
                                <h3 class="text-base font-extrabold {{ $isOutdatedDraft ? 'text-rose-950' : 'text-slate-900' }}">
                                    {{ $pred->title }}
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    <strong>Pedoman:</strong> {{ $pred->regulation_title_snapshot }}
                                    @if ($pred->regulation_number_snapshot)
                                        ({{ $pred->regulation_number_snapshot }})
                                    @endif
                                    &bull; <strong>Tahun {{ $pred->regulation_year_snapshot }}</strong>
                                    @if ($pred->operator)
                                        &bull; Petugas: <strong>{{ $pred->operator->name }}</strong>
                                    @endif
                                </p>
                            </div>

                            @if ($isOutdatedDraft)
                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold"
                                     style="background-color: #FFF0F0; border-color: #FFC1C1; color: #900C0C;">
                                    <span>Draft ini masih memakai pedoman lama dan tidak dapat dilanjutkan. Hapus draft ini lalu mulai simulasi dengan pedoman terbaru.</span>
                                </div>
                            @elseif ($pred->revision_docs_count > 0)
                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-bold"
                                     style="background-color: #FFF0F0; border-color: #FFC1C1; color: #900C0C;">
                                    <span>{{ $pred->revision_docs_count }} dokumen perlu perbaikan sesuai catatan Admin.</span>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($pred->status === 'calculated')
                                <a href="{{ route('operator.predictions.show', $pred) }}"
                                   class="px-4 py-2 rounded-xl text-white text-xs font-bold transition hover:opacity-95"
                                   style="background-color: {{ $opTheme['primary'] }};">
                                    Lihat Hasil
                                </a>
                                @if (! $isArchiveView)
                                    <a href="{{ route('operator.predictions.documents', ['prediction' => $pred, 'component' => 1]) }}"
                                       class="op-hover-border px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-semibold transition">
                                        Perbaiki
                                    </a>
                                @endif
                            @elseif ($isOutdatedDraft)
                                <form method="POST"
                                      action="{{ route('operator.predictions.destroy', $pred) }}"
                                      data-confirm="Draft &quot;{{ $pred->title }}&quot; masih menggunakan pedoman lama ({{ $pred->regulation_title_snapshot ?: 'Pedoman Lama' }}) dan belum dikirim ke Admin. Hapus draft lama ini sekarang untuk mengganti ke simulasi pedoman terbaru?"
                                      data-confirm-title="Ganti ke Pedoman Baru &amp; Hapus Draft Lama"
                                      data-confirm-button="Ya, Hapus &amp; Ganti Pedoman Baru"
                                      data-confirm-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="from_view" value="replace_outdated">
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer shadow-2xs">
                                        Hapus &amp; Ganti Pedoman Baru &rarr;
                                    </button>
                                </form>
                            @else
                                <a href="{{ $pred->current_step === 'questions'
                                        ? route('operator.predictions.questions', ['prediction' => $pred, 'component' => $pred->current_component_order])
                                        : route('operator.predictions.documents', ['prediction' => $pred, 'component' => $pred->current_component_order]) }}"
                                   class="px-4 py-2 rounded-xl text-white text-xs font-bold transition hover:opacity-95"
                                   style="background-color: {{ $opTheme['dark'] }};">
                                    Lanjutkan &rarr;
                                </a>
                            @endif

                            @if ($isArchiveView)
                                <form method="POST" action="{{ route('operator.predictions.restore', $pred) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="px-3.5 py-2 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold transition cursor-pointer inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                        </svg>
                                        <span>Pulihkan</span>
                                    </button>
                                </form>
                            @endif

                            <button type="button"
                                    @click="openManageModal({{ $modalPayload }})"
                                    class="p-2 rounded-xl text-slate-400 hover:bg-[#FFF0F0] hover:text-[#DB0000] transition cursor-pointer"
                                    title="{{ $isArchiveView ? 'Hapus Permanen' : 'Arsipkan atau Hapus' }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($predictions->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50">
                    {{ $predictions->links() }}
                </div>
            @endif
        @endif
    </div>

    <!-- Hidden Action Forms Submitted After Explicit User Choice -->
    <form x-ref="archiveForm" :action="archiveUrl" method="POST" class="hidden">
        @csrf
        @method('PATCH')
    </form>

    <form x-ref="deleteForm" :action="destroyUrl" method="POST" class="hidden">
        @csrf
        @method('DELETE')
        <input type="hidden" name="from_view" value="{{ $view ?? 'aktif' }}">
    </form>

    <!-- Two-Choice Archive vs. Permanent Delete + Second Final Warning Alert Modal -->
    <div x-show="modalOpen"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-[65] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
         style="display: none;"
         role="alertdialog"
         aria-modal="true"
         aria-labelledby="history-action-modal-title">

        <div @click.outside="closeModal()"
             x-show="modalOpen"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="w-full max-w-lg bg-white rounded-2xl shadow-2xl border overflow-hidden"
             style="border-color: {{ $opTheme['soft_border'] }};">

            <!-- Stage 1: Choose Between Archive (Recoverable) and Permanent Delete -->
            <template x-if="stage === 'choice'">
                <div>
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3"
                         style="background-color: {{ $opTheme['light'] }};">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider" style="color: {{ $opTheme['mid'] }};">
                                Kelola Riwayat Simulasi
                            </p>
                            <h3 id="history-action-modal-title" class="text-sm sm:text-base font-extrabold text-slate-900 truncate mt-0.5" x-text="selectedTitle"></h3>
                        </div>
                        <button type="button" @click="closeModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-white transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-3.5">
                        <p class="text-xs sm:text-sm text-slate-600">
                            Pilih tindakan untuk riwayat simulasi ini:
                        </p>

                        <!-- Option 1: Archive (Can Be Restored) -->
                        <button type="button"
                                @click="submitArchive()"
                                class="w-full text-left p-4 rounded-xl border-2 border-slate-200 hover:border-amber-400 hover:bg-amber-50/40 transition flex items-start gap-3.5 group cursor-pointer">
                            <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-extrabold text-slate-900 group-hover:text-amber-900">Arsipkan Simulasi</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                        Bisa Dipulihkan
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                    Sembunyikan simulasi dari daftar aktif. Data dan berkas tetap aman dan masih bisa dipulihkan lagi kapan saja di <strong>Arsip Simulasi</strong>.
                                </p>
                            </div>
                        </button>

                        <!-- Option 2: Permanent Delete (Cannot Be Recovered -> Goes to Stage 2 Warning Alert) -->
                        <button type="button"
                                @click="goToPermanentDeleteAlert()"
                                class="w-full text-left p-4 rounded-xl border-2 border-slate-200 hover:border-[#FF2626] hover:bg-[#FFF0F0]/50 transition flex items-start gap-3.5 group cursor-pointer">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 mt-0.5 border"
                                 style="background-color: #FFF0F0; border-color: #FFC1C1; color: #DB0000;">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-extrabold text-slate-900 group-hover:text-[#900C0C]">Hapus Permanen</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 shrink-0">
                                        Tidak Dapat Dipulihkan
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                                    Hapus simulasi beserta seluruh dokumen pendukungnya secara permanen dari sistem.
                                </p>
                            </div>
                        </button>
                    </div>

                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end">
                        <button type="button"
                                @click="closeModal()"
                                class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 transition cursor-pointer">
                            Batal
                        </button>
                    </div>
                </div>
            </template>

            <!-- Stage 2: Second Explicit Warning Alert Before Permanent Delete -->
            <template x-if="stage === 'confirm_delete'">
                <div>
                    <div class="p-6 flex items-start gap-4">
                        <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 border"
                             style="background-color: #FFF0F0; border-color: #FFC1C1; color: #DB0000;">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>

                        <div class="flex-1 min-w-0 space-y-2">
                            <h3 id="history-action-modal-title" class="text-base font-extrabold text-slate-900">
                                Peringatan: Hapus Permanen Simulasi?
                            </h3>
                            <p class="text-xs sm:text-sm font-bold text-[#900C0C] bg-[#FFF0F0] border border-[#FFC1C1] rounded-xl px-3.5 py-2.5 leading-relaxed">
                                Simulasi yang sudah dihapus permanen tidak akan bisa dipulihkan lagi.
                            </p>
                            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                Simulasi &ldquo;<strong class="text-slate-900" x-text="selectedTitle"></strong>&rdquo; beserta seluruh berkas bukti, skor, dan notifikasi sistem terkait akan dihapus selamanya.
                            </p>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2.5">
                        <button type="button"
                                @click="goBackOrClose()"
                                class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 transition cursor-pointer">
                            <span x-text="canGoBack ? 'Kembali' : 'Batal'"></span>
                        </button>
                        <button type="button"
                                @click="submitPermanentDelete()"
                                class="px-4 py-2 rounded-xl text-white text-xs font-bold shadow-xs transition hover:opacity-95 cursor-pointer"
                                style="background-color: #DB0000;">
                            Ya, Hapus Permanen
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

</div>
@endsection
