@php
    $authUser = auth()->user();
    if ($authUser) {
        \App\Services\NotificationSyncService::syncForUser($authUser);
    }
    $unreadCount = $authUser ? $authUser->unreadNotifications()->count() : 0;
    $allCount = $authUser ? $authUser->notifications()->count() : 0;

    // Sort strictly from newest to oldest (Terbaru -> Terlama: created_at DESC)
    $recentNotifications = $authUser ? $authUser->notifications()->orderBy('created_at', 'desc')->take(20)->get() : collect();

    $unitTheme = null;
    if ($authUser && method_exists($authUser, 'isOperator') && $authUser->isOperator()) {
        $unit = $authUser->resolvedSchoolUnit();
        $jenjang = $unit?->jenjang ?? $authUser->jenjang;
        $unitTheme = $jenjang?->themeColors();
    }

    $accentPrimary = $accent ?? ($unitTheme['primary'] ?? '#2563EB');
    $accentMid = $unitTheme['mid'] ?? ($unitTheme ? $accentPrimary : '#1B4CB8');
    $accentDark = $accentDark ?? ($unitTheme['dark'] ?? '#051847');
    $accentDeep = $unitTheme['deep'] ?? ($unitTheme['dark'] ?? '#051847');
    $accentLight = $unitTheme['light'] ?? '#EEF4FF';
    $accentRowUnread = $unitTheme['light'] ?? '#F4F7FE';
    $accentBorder = $unitTheme['soft_border'] ?? '#C9DCFE';
    $linkColor = $unitTheme ? ($unitTheme['dark'] ?? $accentPrimary) : '#1B4CB8';
@endphp

<div class="sm:relative"
     x-data="{ openNotif: false, filterTab: 'all' }"
     @close-popovers.window="openNotif = false">
    <button type="button"
            @click="if (!openNotif) { $dispatch('notif-opened'); } openNotif = !openNotif"
            aria-label="Notifikasi"
            class="relative p-2 rounded-xl bg-white border text-slate-700 shadow-2xs transition cursor-pointer hover:opacity-90"
            style="border-color: {{ $unitTheme ? $accentBorder : '#C9DCFE' }};">
        <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        @if ($unreadCount > 0)
            <span class="absolute -top-1 -right-1 min-w-[17px] h-[17px] px-1 rounded-full text-[9px] font-bold text-white flex items-center justify-center shadow-xs"
                  style="background-color: {{ $accentPrimary }};">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div x-show="openNotif"
         @click.away="openNotif = false"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
         class="absolute inset-x-3 top-[4.25rem] sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-[420px] rounded-2xl bg-white border shadow-2xl z-50 overflow-hidden"
         style="display: none; border-color: {{ $unitTheme ? $accentBorder : '#C9DCFE' }};">

        <!-- Header with Filter Tabs (Semua vs Belum Dibaca) -->
        <div class="p-3.5 border-b space-y-2.5"
             style="background-color: {{ $accentLight }}; border-color: {{ $unitTheme ? $accentBorder : '#DCE5F6' }};">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold" style="color: {{ $accentDeep }};">Notifikasi Sistem</p>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button type="submit"
                                class="text-[11px] font-bold hover:underline cursor-pointer"
                                style="color: {{ $linkColor }};">
                            Tandai semua dibaca
                        </button>
                    </form>
                @endif
            </div>

            <!-- Segmented Filter Tabs: Semua vs Belum Dibaca -->
            <div class="flex items-center gap-1.5 p-1 rounded-lg bg-white border"
                 style="border-color: {{ $unitTheme ? $accentBorder : '#C9DCFE' }};">
                <button type="button"
                        @click="filterTab = 'all'"
                        class="flex-1 py-1.5 px-2 rounded-md text-center text-xs font-bold transition cursor-pointer"
                        :style="filterTab === 'all' ? 'background-color: {{ $accentDeep }}; color: #ffffff;' : 'color: #475569;'">
                    Semua ({{ $allCount }})
                </button>
                <button type="button"
                        @click="filterTab = 'unread'"
                        class="flex-1 py-1.5 px-2 rounded-md text-center text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer"
                        :style="filterTab === 'unread' ? 'background-color: {{ $accentPrimary }}; color: #ffffff;' : 'color: #475569;'">
                    @if ($unreadCount > 0)
                        <span class="w-1.5 h-1.5 rounded-full"
                              :style="filterTab === 'unread' ? 'background-color: #ffffff;' : 'background-color: {{ $accentPrimary }};'"></span>
                    @endif
                    Belum Dibaca ({{ $unreadCount }})
                </button>
            </div>
        </div>

        <!-- Notification List (Sorted Newest to Oldest) -->
        <div class="divide-y divide-slate-100 max-h-[68vh] sm:max-h-96 overflow-y-auto overscroll-contain">
            @forelse ($recentNotifications as $notif)
                @php
                    $data = $notif->data ?? [];
                    $isUnread = $notif->read_at === null;

                    $targetDocTitle = $data['document_title'] ?? null;
                    $targetPredTitle = $data['prediction_title'] ?? null;
                    $targetRegTitle = $data['regulation_title'] ?? null;
                    $targetSchool = $data['school_name'] ?? null;

                    if (!empty($data['document_id'])) {
                        $targetType = 'Berkas Dokumen';
                        $targetLabel = $targetDocTitle ?: ('Dokumen #' . $data['document_id']);
                    } elseif (!empty($data['prediction_id'])) {
                        $targetType = 'Berkas Simulasi';
                        $targetLabel = $targetPredTitle
                            ?: ($targetRegTitle
                                ? ($targetSchool ? "{$targetSchool} ({$targetRegTitle})" : $targetRegTitle)
                                : ('Prediksi #' . $data['prediction_id']));
                    } else {
                        $targetType = 'Tujuan';
                        $targetLabel = $targetDocTitle ?: ($targetPredTitle ?: ($targetRegTitle ?: ($targetSchool ?: 'Halaman Terkait')));
                    }

                    $hasSpecificTarget = !empty($data['document_id']) || !empty($data['prediction_id']) || !empty($data['action_url']);
                @endphp
                <div x-show="filterTab === 'all' || (filterTab === 'unread' && {{ $isUnread ? 'true' : 'false' }})">
                    <a href="{{ route('notifications.open', $notif->id) }}"
                       class="block p-3.5 transition group hover:bg-slate-50/90"
                       style="{{ $isUnread ? 'background-color: '.$accentRowUnread.';' : '' }}">
                        <div class="flex items-start gap-2.5">
                            <!-- Unread Status Indicator -->
                            <div class="mt-1 shrink-0">
                                @if ($isUnread)
                                    <span class="w-2.5 h-2.5 rounded-full block animate-pulse"
                                          style="background-color: {{ $accentPrimary }};"></span>
                                @else
                                    <span class="w-2 h-2 rounded-full bg-slate-300 block"></span>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-slate-900 leading-snug line-clamp-1">
                                        {{ $data['title'] ?? 'Pembaruan Dokumen' }}
                                    </p>
                                    <span class="text-[10px] text-slate-400 font-mono shrink-0">
                                        {{ $notif->created_at->diffForHumans() }}
                                    </span>
                                </div>

                                <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                    {{ $data['message'] ?? '' }}
                                </p>

                                <!-- Direct Destination Badge & Link -->
                                @if ($hasSpecificTarget)
                                    <div class="pt-1.5 flex items-center justify-between gap-2 border-t border-slate-100">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white border text-slate-700 min-w-0 max-w-[65%] sm:max-w-[260px]"
                                              style="border-color: {{ $unitTheme ? $accentBorder : '#C9DCFE' }};">
                                            <svg class="w-3 h-3 shrink-0" style="color: {{ $linkColor }};" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <span class="truncate"><strong class="text-slate-900 font-bold">{{ $targetType }}:</strong> {{ $targetLabel }}</span>
                                        </span>

                                        <span class="text-[11px] font-bold group-hover:underline flex items-center gap-0.5 shrink-0"
                                              style="color: {{ $linkColor }};">
                                            <span>Buka Berkas</span>
                                            <span>&rarr;</span>
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="px-4 py-8 text-center text-xs text-slate-400">
                    Belum ada notifikasi sistem.
                </div>
            @endforelse

            <div x-show="filterTab === 'unread' && {{ $unreadCount === 0 ? 'true' : 'false' }}"
                 class="px-4 py-8 text-center text-xs text-slate-400">
                Semua notifikasi sudah dibaca.
            </div>
        </div>
    </div>
</div>
