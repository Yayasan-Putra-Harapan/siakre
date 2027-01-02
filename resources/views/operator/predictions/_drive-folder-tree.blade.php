@foreach ($folderNodes as $folder)
    @php
        $folderId = (int) $folder['id'];
        $allFolderAttached = empty($folder['unattached_ids']);
        $unattachedJson = \Illuminate\Support\Js::from($folder['unattached_ids']);
        $folderSearchJson = \Illuminate\Support\Js::from($folder['search_text']);
        $folderOwnNameJson = \Illuminate\Support\Js::from(strtolower($folder['name']));
        $subfoldersCount = count($folder['children'] ?? []);
        $unattachedCount = count($folder['unattached_ids']);
        $totalInFolder = (int) $folder['total_files'];
    @endphp

    <div x-show="archiveSearch.trim() === '' || {{ $folderSearchJson }}.includes(archiveSearch.trim().toLowerCase())"
         class="transition">
        <!-- Folder Row -->
        <div class="op-hover-row p-3 sm:px-4 flex items-center justify-between gap-2.5 transition"
             :style="isFolderFullySelected({{ $unattachedJson }}) ? 'background-color: {{ $opTheme['light'] }};' : ''">
            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <!-- Expand / Collapse Chevron (>) -->
                <button type="button"
                        @click.stop="toggleOpenFolder({{ $folderId }})"
                        :aria-expanded="isFolderOpen({{ $folderId }}, {{ $folderSearchJson }}).toString()"
                        title="Lihat isi folder"
                        class="w-6 h-6 rounded-lg hover:bg-slate-200/70 flex items-center justify-center text-slate-500 transition cursor-pointer shrink-0">
                    <svg class="w-4 h-4 transition-transform duration-150"
                         :class="isFolderOpen({{ $folderId }}, {{ $folderSearchJson }}) ? 'rotate-90 text-slate-800' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </button>

                <!-- Folder Checkbox (Selects / Unselects All Files in Folder & Subfolders) -->
                <input type="checkbox"
                       name="archive_folder_ids[]"
                       value="{{ $folderId }}"
                       @disabled($allFolderAttached)
                       :checked="isFolderFullySelected({{ $unattachedJson }})"
                       x-effect="$el.indeterminate = isFolderPartiallySelected({{ $unattachedJson }})"
                       @change="toggleDriveFolder({{ $unattachedJson }})"
                       class="w-4 h-4 rounded border-slate-300 shrink-0 {{ $allFolderAttached ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}"
                       style="accent-color: {{ $opTheme['primary'] }};">

                <!-- Clickable Folder Name & Metadata (Toggles Expand) -->
                <button type="button"
                        @click="toggleOpenFolder({{ $folderId }})"
                        class="flex items-center gap-2.5 min-w-0 flex-1 text-left cursor-pointer">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" style="color: {{ $opTheme['primary'] }};" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M10 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z" />
                    </svg>
                    <div class="min-w-0">
                        <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ $folder['name'] }}</p>
                        <p class="text-[11px] text-slate-500 truncate">
                            @if ($allFolderAttached)
                                Semua ({{ $totalInFolder }} file) sudah terpasang
                            @else
                                <span x-text="countSelectedInFolder({{ $unattachedJson }}) > 0
                                    ? (countSelectedInFolder({{ $unattachedJson }}) + '/' + {{ $unattachedCount }} + ' file dipilih')
                                    : ('{{ $totalInFolder }} file{{ $subfoldersCount > 0 ? ' • '.$subfoldersCount.' subfolder' : '' }}')"></span>
                            @endif
                        </p>
                    </div>
                </button>
            </div>

            <button type="button"
                    @click="toggleOpenFolder({{ $folderId }})"
                    class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-600 shrink-0 cursor-pointer transition">
                <span x-text="isFolderOpen({{ $folderId }}, {{ $folderSearchJson }}) ? 'Tutup' : 'Lihat isi'"></span>
            </button>
        </div>

        <!-- Expanded Folder Contents (Nested Subfolders + Direct Files, kept in DOM via x-show) -->
        <div x-show="isFolderOpen({{ $folderId }}, {{ $folderSearchJson }})"
             style="display: none;"
             class="bg-slate-50/50 border-t border-slate-100 pl-5 sm:pl-8">
            <div class="border-l-2 border-slate-200 divide-y divide-slate-100">
                @if (!empty($folder['children']))
                    @include('operator.predictions._drive-folder-tree', [
                        'folderNodes' => $folder['children'],
                        'depth' => ($depth ?? 0) + 1,
                        'opTheme' => $opTheme,
                        'attachedArchiveIds' => $attachedArchiveIds,
                    ])
                @endif

                @foreach ($folder['files'] as $af)
                    @php
                        $isAlreadyOnComp = in_array($af->id, $attachedArchiveIds, true);
                        $fileHaystackJson = \Illuminate\Support\Js::from(strtolower(trim(($af->title ?? '').' '.$af->file_name)));
                        $afPreviewPayload = \Illuminate\Support\Js::from([
                            'url' => route('operator.drive.files.preview', $af),
                            'downloadUrl' => route('operator.drive.files.download', $af),
                            'name' => $af->title ? $af->title.' ('.$af->file_name.')' : $af->file_name,
                            'extension' => strtolower($af->file_extension ?? pathinfo($af->file_name, PATHINFO_EXTENSION)),
                        ]);
                    @endphp
                    <div x-show="archiveSearch.trim() === '' || ({{ $folderOwnNameJson }}.includes(archiveSearch.trim().toLowerCase()) && {{ $depth ?? 0 }} >= 0) || {{ $fileHaystackJson }}.includes(archiveSearch.trim().toLowerCase())"
                         class="op-hover-row p-2.5 sm:px-4 flex items-center justify-between gap-3 bg-white/80 transition">
                        <label class="flex items-center gap-3 min-w-0 flex-1 {{ $isAlreadyOnComp ? 'opacity-60' : 'cursor-pointer' }}">
                            <input type="checkbox"
                                   name="archive_ids[]"
                                   value="{{ $af->id }}"
                                   x-model="selectedArchiveIds"
                                   @disabled($isAlreadyOnComp)
                                   class="w-4 h-4 rounded border-slate-300 cursor-pointer shrink-0"
                                   style="accent-color: {{ $opTheme['primary'] }};">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-mono font-bold uppercase border"
                                          style="background-color: {{ $opTheme['light'] }}; color: {{ $opTheme['deep'] ?? $opTheme['dark'] }}; border-color: {{ $opTheme['soft_border'] }};">
                                        {{ strtoupper($af->file_extension) }}
                                    </span>
                                    <span class="text-xs font-bold text-slate-900 truncate">{{ $af->title ?: $af->file_name }}</span>
                                    @if ($isAlreadyOnComp)
                                        <span class="px-2 py-0.2 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Terpasang
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $af->file_name }} &bull; {{ $af->formatted_file_size }}</p>
                            </div>
                        </label>

                        <button type="button"
                                @click="$dispatch('open-file-preview', {{ $afPreviewPayload }})"
                                class="op-hover-border px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold text-xs shrink-0 cursor-pointer">
                            Pratinjau
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endforeach
