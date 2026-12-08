@props([
    'name' => 'master_user_id',
    'items' => [],
    'selected' => null,
    'placeholder' => '-- Pilih Pegawai / Guru --',
    'emptyText' => 'Tidak ada pegawai yang cocok dengan pencarian.',
    'disabledExpr' => null,
    'required' => false,
])

@php
    $normalizedItems = collect($items)->map(static function ($row): array {
        $roleRaw = (string) ($row['role_label'] ?? ($row['role'] ?? 'Staf'));
        $roleClean = ucwords(str_replace('_', ' ', strtolower(trim($roleRaw))));

        return [
            'id' => (string) ($row['id'] ?? $row['master_user_id'] ?? ''),
            'name' => trim((string) ($row['name'] ?? '')),
            'email' => trim((string) ($row['email'] ?? '')),
            'role_label' => $roleClean,
            'unit_code' => strtoupper(trim((string) ($row['unit_code'] ?? ''))),
            'unit_label' => trim((string) ($row['unit_label'] ?? 'Yayasan')),
        ];
    })->filter(static fn (array $r): bool => $r['id'] !== '')->values()->all();

    $initialId = $selected !== null && $selected !== '' ? (string) $selected : '';
@endphp

<div x-data="{
        open: false,
        search: '',
        selectedId: @js($initialId),
        items: @js($normalizedItems),

        get selectedItem() {
            return this.items.find(i => i.id === String(this.selectedId)) || null;
        },

        get filteredItems() {
            const q = this.search.trim().toLowerCase();
            if (!q) {
                return this.items;
            }

            return this.items.filter(i =>
                i.name.toLowerCase().includes(q)
                || i.email.toLowerCase().includes(q)
                || i.role_label.toLowerCase().includes(q)
                || i.unit_code.toLowerCase().includes(q)
                || i.unit_label.toLowerCase().includes(q)
            );
        },

        initials(name) {
            const parts = String(name || 'Y').trim().split(/\s+/).filter(Boolean);
            if (parts.length === 1) {
                return parts[0].substring(0, 2).toUpperCase();
            }
            return (parts[0][0] + parts[1][0]).toUpperCase();
        },

        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.$nextTick(() => this.$refs.searchBox?.focus());
            }
        },

        choose(id) {
            this.selectedId = String(id);
            this.open = false;
            this.search = '';
        },

        clear() {
            this.selectedId = '';
            this.search = '';
        }
     }"
     @click.outside="open = false"
     @keydown.escape.stop="open = false"
     class="relative">

    <input type="hidden"
           name="{{ $name }}"
           :value="selectedId"
           @if($disabledExpr) :disabled="{{ $disabledExpr }}" @endif
           @if($required) required @endif>

    <!-- Interactive Picker Trigger -->
    <button type="button"
            @click="toggle()"
            :aria-expanded="open.toString()"
            class="w-full text-left px-3.5 py-2.5 rounded-xl border bg-white transition flex items-center justify-between gap-3 cursor-pointer shadow-2xs"
            :class="open
                ? 'border-[#2563EB] ring-3 ring-[#C9DCFE]/70'
                : 'border-[#B2CCFD] hover:border-[#2563EB]'">

        <template x-if="selectedItem">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-[#0F327F] to-[#2563EB] text-white font-bold text-[11px] flex items-center justify-center shrink-0 shadow-2xs"
                     x-text="initials(selectedItem.name)"></div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs sm:text-sm font-bold text-[#051847] truncate" x-text="selectedItem.name"></span>
                        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE] shrink-0"
                              x-show="selectedItem.unit_code"
                              x-text="selectedItem.unit_code"></span>
                        <span class="px-1.5 py-0.2 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 shrink-0"
                              x-text="selectedItem.role_label"></span>
                    </div>
                    <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="selectedItem.email + ' • ' + selectedItem.unit_label"></p>
                </div>
            </div>
        </template>

        <template x-if="!selectedItem">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <div class="w-8 h-8 rounded-lg bg-[#EEF4FF] border border-[#C9DCFE] text-[#2563EB] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1 flex items-center justify-between gap-2">
                    <span class="text-xs text-slate-500 font-medium truncate">{{ $placeholder }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE] shrink-0"
                          x-text="items.length + ' tersedia'"></span>
                </div>
            </div>
        </template>

        <div class="flex items-center gap-1 shrink-0">
            <span x-show="selectedItem"
                  @click.stop="clear()"
                  role="button"
                  title="Hapus pilihan"
                  class="p-1 rounded-md text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </span>
            <svg class="w-4 h-4 text-[#1B4CB8] transition-transform duration-200"
                 :class="open ? 'rotate-180' : ''"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </div>
    </button>

    <!-- Styled Searchable Scrollable Dropdown Panel -->
    <div x-show="open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         style="display: none;"
         class="mt-2 rounded-2xl border border-[#B2CCFD] bg-white shadow-xl shadow-[#051847]/12 overflow-hidden z-30">

        <!-- Sticky Search Header -->
        <div class="p-2.5 bg-[#F5F8FE] border-b border-[#DCE5F6] flex items-center gap-2">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#2563EB]">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input x-ref="searchBox"
                       x-model="search"
                       type="text"
                       @keydown.enter.prevent="if (filteredItems.length === 1) { choose(filteredItems[0].id); }"
                       placeholder="Cari nama, email, jabatan, atau unit (PG, TK, SD, SMP, SMA)..."
                       class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-[#C9DCFE] bg-white text-xs text-[#051847] placeholder:text-slate-400 focus:outline-none focus:border-[#2563EB] focus:ring-2 focus:ring-[#C9DCFE]">
            </div>
            <span class="px-2 py-1 rounded-lg bg-white border border-[#DCE5F6] text-[10px] font-bold text-[#0F327F] font-mono shrink-0"
                  x-text="filteredItems.length + '/' + items.length"></span>
        </div>

        <!-- Scrollable Items Container -->
        <div class="max-h-56 overflow-y-auto p-1.5 space-y-1 bg-white">
            <template x-if="filteredItems.length === 0">
                <div class="py-6 px-4 text-center text-xs text-slate-500">
                    {{ $emptyText }}
                </div>
            </template>

            <template x-for="item in filteredItems" :key="item.id">
                <button type="button"
                        @click="choose(item.id)"
                        class="w-full text-left px-3 py-2 rounded-xl border transition flex items-center justify-between gap-2.5 cursor-pointer"
                        :class="selectedId === item.id
                            ? 'bg-[#EEF4FF] border-[#2563EB]/45 ring-1 ring-[#C9DCFE]'
                            : 'bg-white border-transparent hover:bg-[#F5F8FE] hover:border-[#DCE5F6]'">

                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <div class="w-8 h-8 rounded-lg font-bold text-[11px] flex items-center justify-center shrink-0 transition"
                             :class="selectedId === item.id
                                ? 'bg-[#2563EB] text-white shadow-2xs'
                                : 'bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]'"
                             x-text="initials(item.name)"></div>

                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-[#051847] truncate" x-text="item.name"></p>
                            <p class="text-[11px] text-slate-500 truncate" x-text="item.email"></p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200/80 hidden sm:inline-block"
                              x-text="item.role_label"></span>
                        <span x-show="item.unit_code"
                              class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#EEF4FF] text-[#1B4CB8] border border-[#C9DCFE]"
                              x-text="item.unit_code"></span>
                        <svg x-show="selectedId === item.id"
                             class="w-4 h-4 text-[#2563EB] shrink-0"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                </button>
            </template>
        </div>
    </div>
</div>
