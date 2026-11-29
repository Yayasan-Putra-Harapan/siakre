@php
    $confirmAccent = $accent ?? '#009FE3';
    $confirmDark = $accentDark ?? '#0B4274';
@endphp

<!-- Global In-System Confirmation Modal (Replaces Browser Native confirm()) -->
<div x-data="{
        isOpen: false,
        title: 'Konfirmasi Tindakan',
        message: '',
        confirmLabel: 'Ya, Lanjutkan',
        variant: 'danger',
        pendingForm: null,
        pendingSubmitter: null,

        init() {
            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement)) {
                    return;
                }

                if (form.dataset.confirmBypass === '1') {
                    delete form.dataset.confirmBypass;
                    return;
                }

                const submitter = event.submitter || null;
                const sourceEl = (submitter && submitter.dataset.confirm) ? submitter : (form.dataset.confirm ? form : null);
                if (!sourceEl) {
                    return;
                }

                event.preventDefault();

                this.pendingForm = form;
                this.pendingSubmitter = submitter;
                this.message = sourceEl.dataset.confirm;
                this.title = sourceEl.dataset.confirmTitle || (sourceEl.dataset.confirmVariant === 'warning' ? 'Konfirmasi Perubahan' : 'Konfirmasi Hapus');
                this.confirmLabel = sourceEl.dataset.confirmButton || (sourceEl.dataset.confirmVariant === 'success' ? 'Ya, Aktifkan' : 'Ya, Hapus');
                this.variant = sourceEl.dataset.confirmVariant || 'danger';
                this.isOpen = true;

                this.$nextTick(() => {
                    this.$refs.cancelBtn?.focus();
                });
            });
        },

        proceed() {
            const form = this.pendingForm;
            const submitter = this.pendingSubmitter;
            this.close();

            if (!form) {
                return;
            }

            form.dataset.confirmBypass = '1';
            if (typeof form.requestSubmit === 'function') {
                if (submitter && form.contains(submitter)) {
                    form.requestSubmit(submitter);
                } else {
                    form.requestSubmit();
                }
            } else {
                form.submit();
            }
        },

        close() {
            this.isOpen = false;
            this.pendingForm = null;
            this.pendingSubmitter = null;
        }
     }"
     @keydown.escape.window="if (isOpen) { close(); }"
     x-show="isOpen"
     x-transition:enter="transition ease-out duration-150"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-100"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs"
     style="display: none;"
     role="alertdialog"
     aria-modal="true"
     aria-labelledby="siakre-confirm-title"
     aria-describedby="siakre-confirm-message">

    <div @click.outside="close()"
         x-show="isOpen"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2"
         class="w-full max-w-md bg-white rounded-xl shadow-xl border border-slate-200 overflow-hidden">

        <div class="p-6">
            <div class="flex items-start gap-4">
                <!-- Variant Icon Badge -->
                <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 border"
                     :class="{
                         'bg-rose-50 text-rose-600 border-rose-200': variant === 'danger',
                         'bg-amber-50 text-amber-600 border-amber-200': variant === 'warning',
                         'bg-emerald-50 text-emerald-600 border-emerald-200': variant === 'success',
                         'bg-sky-50 text-sky-600 border-sky-200': variant === 'primary'
                     }">
                    <template x-if="variant === 'danger'">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </template>
                    <template x-if="variant === 'warning'">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </template>
                    <template x-if="variant === 'success'">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </template>
                    <template x-if="variant === 'primary'">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </template>
                </div>

                <div class="min-w-0 flex-1">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block mb-1">
                        Konfirmasi Tindakan
                    </span>
                    <h3 id="siakre-confirm-title" class="text-base font-bold text-slate-900 leading-snug" x-text="title"></h3>
                    <p id="siakre-confirm-message" class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed" x-text="message"></p>
                </div>
            </div>
        </div>

        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5">
            <button type="button"
                    x-ref="cancelBtn"
                    @click="close()"
                    class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs sm:text-sm font-semibold transition cursor-pointer">
                Batal
            </button>
            <button type="button"
                    @click="proceed()"
                    class="px-4 py-2 rounded-lg text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer"
                    :class="{
                        'bg-rose-600 hover:bg-rose-700': variant === 'danger',
                        'bg-amber-600 hover:bg-amber-700': variant === 'warning',
                        'bg-emerald-600 hover:bg-emerald-700': variant === 'success',
                        'bg-slate-900 hover:bg-slate-800': variant === 'primary'
                    }"
                    x-text="confirmLabel">
            </button>
        </div>
    </div>
</div>

