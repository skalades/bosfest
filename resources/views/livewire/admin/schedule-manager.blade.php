<div
    class="space-y-4 sm:space-y-6"
    x-data="{
        mobileEditorOpen: false,
        mobileFiltersOpen: false,
        openMatchEditor() {
            this.mobileEditorOpen = true;
            this.$nextTick(() => {
                this.$refs.scheduleStudio?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }
    }"
>
    @can('edit_schedule')
        {{-- Mobile Compact Editor Launcher Bar (< lg) --}}
        <div class="no-print lg:hidden rounded-2xl bg-white border border-[#e4e9f2] p-3.5 shadow-[0_1px_3px_rgba(16,29,59,0.04)] flex items-center justify-between gap-2.5">
            <div class="min-w-0">
                <div class="text-xs font-extrabold text-[#101d3b] truncate">Studio Penjadwalan</div>
                <div class="mt-0.5">
                    <x-ui.badge :variant="$isPublished ? 'success' : 'warning'" dot>
                        {{ $isPublished ? 'Dipublikasikan' : 'Draf / Ada Perubahan' }}
                    </x-ui.badge>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="mobileEditorOpen = !mobileEditorOpen"
                    class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-extrabold transition-colors cursor-pointer"
                    :class="mobileEditorOpen ? 'bg-[#0e1a35] text-white' : 'bg-[#edf2ff] text-[#284ec7] border border-[#d6e2ff]'"
                >
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                    <span x-text="mobileEditorOpen ? 'Tutup Editor' : 'Atur Jadwal'"></span>
                </button>
            </div>
        </div>

        {{-- Tabbed Single / Bulk Schedule Studio (Collapsible on Mobile, Always Open on Desktop) --}}
        <div x-ref="scheduleStudio" :class="mobileEditorOpen ? 'block' : 'hidden lg:block'">
        <x-ui.card
            title="Studio Penjadwalan Pertandingan"
            subtitle="Atur satuan atau massal (bulk) dengan validasi bentrok venue otomatis. Perubahan tersinkron ke Bracket, Live Match, Laporan & Portal Publik."
            icon="calendar-clock"
            divided
            x-data="{ editorTab: 'single' }"
        >
            <x-slot:actions>
                <x-ui.badge :variant="$isPublished ? 'success' : 'warning'" dot>
                    {{ $isPublished ? 'Dipublikasikan' : 'Draf / Ada Perubahan' }}
                </x-ui.badge>
                <div class="adm-segmented no-print">
                    <button type="button" @click="editorTab = 'single'" :class="editorTab === 'single' ? 'is-active' : ''" class="adm-segmented-btn">
                        Jadwal Satuan
                    </button>
                    <button type="button" @click="editorTab = 'bulk'" :class="editorTab === 'bulk' ? 'is-active' : ''" class="adm-segmented-btn">
                        Massal (Bulk)
                    </button>
                </div>
            </x-slot:actions>

            {{-- Single Match Editor --}}
            <div x-show="editorTab === 'single'" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <div>
                        <label class="adm-label">Kode Match</label>
                        <select wire:model.live="selectedMatchId" wire:change="selectMatch($event.target.value)" class="adm-select font-bold">
                            @foreach ($allMatches as $m)
                                <option value="{{ $m->id }}">#{{ $m->match_number }} · {{ $m->phase->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="adm-label">Tanggal</label>
                        <input type="date" wire:model="scheduledDate" class="adm-input tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Jam Mulai</label>
                        <input type="time" wire:model="startTime" wire:change="calculateEndTime" class="adm-input tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Jam Selesai</label>
                        <input type="time" wire:model="endTime" class="adm-input tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Durasi (menit)</label>
                        <input type="number" min="1" wire:model="durationMinutes" wire:change="calculateEndTime" class="adm-input tabular-nums font-semibold">
                    </div>
                    <div>
                        <label class="adm-label">Venue / Lapangan</label>
                        <input type="text" wire:model="venue" placeholder="Lapangan Utama SMKN 2 Garut" class="adm-input">
                    </div>
                    <div>
                        <label class="adm-label">Zona Waktu</label>
                        <select wire:model="timezone" class="adm-select">
                            <option value="Asia/Jakarta">WIB (Asia/Jakarta)</option>
                            <option value="Asia/Makassar">WITA (Asia/Makassar)</option>
                            <option value="Asia/Jayapura">WIT (Asia/Jayapura)</option>
                        </select>
                    </div>
                    <div>
                        <label class="adm-label">Status</label>
                        <select wire:model="status" class="adm-select font-semibold">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}">{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @error('schedule')
                    <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
                @enderror

                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#edf1f7]">
                    <x-ui.button variant="navy" wire:click="saveSingle" wire:loading.attr="disabled">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Simpan Jadwal</span>
                    </x-ui.button>
                    <x-ui.button variant="success" wire:click="publishSchedule" wire:confirm="Publikasikan seluruh jadwal resmi ke Portal Publik?">
                        <i data-lucide="globe" class="w-3.5 h-3.5"></i>
                        <span>Publikasikan Jadwal</span>
                    </x-ui.button>
                    <x-ui.button variant="light" onclick="window.print()">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                        <span>Cetak Jadwal</span>
                    </x-ui.button>
                    @if ($canResetMatches && $selectedMatch)
                        <x-ui.button
                            variant="danger"
                            wire:click="resetMatch({{ $selectedMatch->id }})"
                            wire:confirm="Reset Match #{{ $selectedMatch->match_number }} ({{ $selectedMatch->teamDisplayName('home') }} vs {{ $selectedMatch->teamDisplayName('away') }})? Skor, penalti, timer, seluruh kejadian, dan pengesahan akan dikembalikan ke 0:0."
                            :disabled="$selectedMatch->is_locked || ! $selectedMatch->hasResettableState()"
                            title="{{ $selectedMatch->is_locked ? 'Buka kunci laporan terlebih dahulu' : ($selectedMatch->hasResettableState() ? 'Reset pertandingan ke kondisi awal' : 'Pertandingan masih dalam kondisi awal') }}"
                        >
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            <span>Reset Pertandingan</span>
                        </x-ui.button>
                    @endif
                </div>
            </div>

            {{-- Bulk Schedule Generator --}}
            <div x-show="editorTab === 'bulk'" style="display: none;" class="no-print space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
                    <div>
                        <label class="adm-label">Dari Match</label>
                        <input type="number" min="109" max="144" wire:model="bulkFrom" class="adm-input font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Sampai Match</label>
                        <input type="number" min="109" max="144" wire:model="bulkTo" class="adm-input font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Tanggal</label>
                        <input type="date" wire:model="bulkDate" class="adm-input tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Jam Mulai Pertama</label>
                        <input type="time" wire:model="bulkStart" class="adm-input tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Durasi (menit)</label>
                        <input type="number" min="1" wire:model="bulkDuration" class="adm-input tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Interval (menit)</label>
                        <input type="number" min="0" wire:model="bulkInterval" class="adm-input tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Istirahat tiap (laga)</label>
                        <input type="number" min="0" wire:model="bulkBreakAfter" class="adm-input tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Lama Istirahat (mnt)</label>
                        <input type="number" min="0" wire:model="bulkBreakDuration" class="adm-input tabular-nums">
                    </div>
                    <div>
                        <label class="adm-label">Venue</label>
                        <input type="text" wire:model="bulkVenue" class="adm-input">
                    </div>
                    <div>
                        <label class="adm-label">Zona Waktu</label>
                        <select wire:model="bulkTimezone" class="adm-select">
                            <option value="Asia/Jakarta">WIB</option>
                            <option value="Asia/Makassar">WITA</option>
                            <option value="Asia/Jayapura">WIT</option>
                        </select>
                    </div>
                </div>

                @error('bulk')
                    <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
                @enderror

                <div class="flex items-center justify-between gap-3 pt-2 border-t border-[#edf1f7]">
                    <p class="text-xs text-[#64748b]">Menjadwalkan rentang kode match secara berurutan dengan validasi bentrok venue otomatis.</p>
                    <x-ui.button variant="secondary" wire:click="applyBulk" wire:confirm="Terapkan jadwal massal ke rentang pertandingan yang dipilih? Jadwal sebelumnya akan diganti.">
                        <i data-lucide="layers" class="w-3.5 h-3.5"></i>
                        <span>Terapkan ke Semua</span>
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>
        </div>
    @endcan

    {{-- Full Match Table & Calendar View --}}
    <x-ui.card title="Seluruh Pertandingan (#109 – #144)" subtitle="Filter berdasarkan kode, tim, tanggal, fase, venue, atau status pertandingan." icon="calendar-days" :padded="false">
        <x-slot:actions>
            <div class="adm-segmented no-print">
                <button type="button" wire:click="$set('viewMode', 'list')" class="adm-segmented-btn {{ $viewMode === 'list' ? 'is-active' : '' }}">
                    <i data-lucide="list" class="w-3.5 h-3.5"></i>
                    <span>Daftar</span>
                </button>
                <button type="button" wire:click="$set('viewMode', 'calendar')" class="adm-segmented-btn {{ $viewMode === 'calendar' ? 'is-active' : '' }}">
                    <i data-lucide="calendar-range" class="w-3.5 h-3.5"></i>
                    <span>Kalender</span>
                </button>
            </div>
        </x-slot:actions>

        @php
            $activeFilterCount = collect([$filterDate, $filterPhase, $filterVenue, $filterStatus])->filter(fn ($v) => filled($v))->count();
        @endphp

        <div class="no-print px-4 sm:px-5 py-3.5 border-b border-[#edf1f7] bg-[#fafcff] space-y-2.5">
            {{-- Mobile Search + Filter Drawer Trigger --}}
            <div class="flex items-center gap-2 lg:hidden">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-[#94a3b8] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="search" wire:model.live.debounce.250ms="search" placeholder="Cari kode / tim / venue..." class="adm-input adm-input-sm pl-8">
                </div>
                <button
                    type="button"
                    @click="mobileFiltersOpen = !mobileFiltersOpen"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-3 min-h-[40px] text-xs font-extrabold shrink-0 cursor-pointer transition-colors"
                    :class="mobileFiltersOpen || {{ $activeFilterCount > 0 ? 'true' : 'false' }} ? 'bg-[#0e1a35] text-white border-[#0e1a35]' : 'bg-white text-[#1e2e4f] border-[#dce3ef]'"
                >
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                    <span>Filter</span>
                    @if ($activeFilterCount > 0)
                        <span class="rounded-full bg-[var(--blue)] text-white px-1.5 text-[10px] tabular-nums">{{ $activeFilterCount }}</span>
                    @endif
                </button>
            </div>

            {{-- Full Filter Grid (Always visible on lg+, toggleable on mobile) --}}
            <div :class="mobileFiltersOpen ? 'grid' : 'hidden lg:grid'" class="grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                <div class="relative hidden lg:block">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-[#94a3b8] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="search" wire:model.live.debounce.250ms="search" placeholder="Cari kode / tim / venue..." class="adm-input adm-input-sm pl-8">
                </div>
                <input type="date" wire:model.live="filterDate" class="adm-input adm-input-sm tabular-nums">
                <select wire:model.live="filterPhase" class="adm-select adm-select-sm">
                    <option value="">Semua Fase</option>
                    @foreach ($phases as $p)
                        <option value="{{ $p->value }}">{{ $p->label() }}</option>
                    @endforeach
                </select>
                <select wire:model.live="filterVenue" class="adm-select adm-select-sm">
                    <option value="">Semua Venue</option>
                    @foreach ($venues as $v)
                        <option value="{{ $v }}">{{ $v }}</option>
                    @endforeach
                </select>
                <select wire:model.live="filterStatus" class="adm-select adm-select-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($viewMode === 'list')
            {{-- Mobile / Tablet / Laptop Card Rows (Zero Horizontal Scroll) --}}
            <div class="xl:hidden divide-y divide-[#edf1f7]">
                @forelse ($matches as $m)
                    @php $conf = $conflicts[$m->match_number] ?? null; @endphp
                    <div class="p-4 transition-colors {{ $conf ? 'bg-[#fff5f0]' : ($selectedMatchId === $m->id ? 'bg-[#edf2ff]/60' : 'hover:bg-[#f8faff]') }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-md bg-[#edf1f9] px-2 py-0.5 text-[11px] font-extrabold tabular-nums text-[#101d3b]">#{{ $m->match_number }}</span>
                                <span class="text-xs font-extrabold text-[#101d3b]">{{ $m->phase->label() }}</span>
                            </div>
                            <x-ui.badge :variant="$conf ? 'danger' : $m->statusVariant()" :dot="$m->status->value === 'live'">
                                {{ $m->statusLabel() }}{{ $conf ? " · Bentrok #{$conf}" : '' }}
                            </x-ui.badge>
                        </div>

                        <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2 rounded-xl bg-[#f8fafd] border border-[#edf1f7] px-3 py-2 mb-2.5">
                            <span class="text-xs font-bold text-[#101d3b] text-right truncate">{{ $m->teamDisplayName('home') }}</span>
                            <span class="inline-flex items-center justify-center min-w-[50px] rounded-lg bg-white border border-[#e2e8f2] px-2 py-0.5 text-xs font-extrabold tabular-nums text-[#101d3b]">
                                {{ $m->home_score }} : {{ $m->away_score }}
                            </span>
                            <span class="text-xs font-bold text-[#101d3b] text-left truncate">{{ $m->teamDisplayName('away') }}</span>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11.5px] text-[#64748b]">
                            <div class="tabular-nums">
                                <span class="font-semibold text-[#334155]">{{ $m->scheduled_date ? $m->scheduled_date->format('d M Y') : 'Belum diisi' }}</span>
                                @if ($m->start_time)
                                    <span> · {{ $m->start_time }}–{{ $m->end_time ?: '—' }} {{ $m->timezoneLabel() }}</span>
                                @endif
                                <span class="block sm:inline sm:before:content-['_·_']">{{ $m->venue ?: 'Venue belum diisi' }}</span>
                            </div>

                            <div class="no-print inline-flex items-center gap-2 shrink-0">
                                @can('edit_schedule')
                                    <button type="button" wire:click="selectMatch({{ $m->id }})" @click="openMatchEditor()" class="rounded-xl border border-[#dce3ef] bg-white px-3 py-1.5 text-xs font-bold text-[#101d3b] hover:border-[var(--blue)] hover:text-[var(--blue)] cursor-pointer active:scale-95">
                                        Atur
                                    </button>
                                @endcan
                                @if ($canResetMatches)
                                    @php $canResetRow = ! $m->is_locked && $m->hasResettableState(); @endphp
                                    <button
                                        type="button"
                                        wire:click="resetMatch({{ $m->id }})"
                                        wire:confirm="Reset Match #{{ $m->match_number }} ({{ $m->teamDisplayName('home') }} vs {{ $m->teamDisplayName('away') }})? Skor, penalti, timer, seluruh kejadian, dan pengesahan akan dikembalikan ke 0:0."
                                        @disabled(! $canResetRow)
                                        title="{{ $m->is_locked ? 'Buka kunci laporan terlebih dahulu' : ($canResetRow ? 'Reset pertandingan ke kondisi awal' : 'Pertandingan masih dalam kondisi awal') }}"
                                        class="inline-flex items-center gap-1 rounded-xl border border-[#fecdd3] bg-[#fff1f2] px-3 py-1.5 text-xs font-bold text-[#be2c38] hover:bg-[#ffe4e6] disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer active:scale-95"
                                    >
                                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                        <span>Reset</span>
                                    </button>
                                @endif
                                <a href="{{ route('admin.live', ['match' => $m->match_number]) }}" class="rounded-xl bg-[#edf2ff] px-3 py-1.5 text-xs font-extrabold text-[#284ec7] hover:bg-[#dce6ff]">
                                    Live →
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center text-xs text-[#64748b]">Tidak ada pertandingan sesuai filter.</div>
                @endforelse
            </div>

            {{-- Wide Desktop Compact Table (Zero Horizontal Scroll) --}}
            <div class="hidden xl:block max-h-[680px] overflow-y-auto">
                <table class="adm-table">
                    <thead>
                        <tr class="sticky top-0 z-10">
                            <th>Laga</th>
                            <th>Pertandingan &amp; Skor</th>
                            <th>Jadwal &amp; Venue</th>
                            <th>Status</th>
                            <th class="no-print text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($matches as $m)
                            @php $conf = $conflicts[$m->match_number] ?? null; @endphp
                            <tr class="{{ $conf ? '!bg-[#fff5f0]' : ($selectedMatchId === $m->id ? '!bg-[#edf2ff]/70' : '') }}">
                                <td class="whitespace-nowrap">
                                    <div class="font-extrabold tabular-nums text-[#101d3b]">#{{ $m->match_number }}</div>
                                    <div class="text-[11px] font-semibold text-[#64748b]">{{ $m->phase->label() }}</div>
                                </td>
                                <td>
                                    <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2.5">
                                        <span class="font-bold text-[#101d3b] text-right truncate">{{ $m->teamDisplayName('home') }}</span>
                                        <span class="inline-flex items-center justify-center min-w-[52px] rounded-lg bg-[#f1f5fb] px-2 py-0.5 font-extrabold tabular-nums text-[#101d3b]">
                                            {{ $m->home_score }} : {{ $m->away_score }}
                                        </span>
                                        <span class="font-bold text-[#101d3b] text-left truncate">{{ $m->teamDisplayName('away') }}</span>
                                    </div>
                                </td>
                                <td class="tabular-nums">
                                    <div class="font-semibold text-[#101d3b]">
                                        {{ $m->scheduled_date ? $m->scheduled_date->format('d M Y') : 'Belum diisi' }}
                                        @if ($m->start_time)
                                            <span class="text-[#64748b] font-normal">· {{ $m->start_time }}–{{ $m->end_time ?: '—' }} {{ $m->timezoneLabel() }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[#64748b] truncate max-w-[220px]">{{ $m->venue ?: 'Venue belum diisi' }}</div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <x-ui.badge :variant="$conf ? 'danger' : $m->statusVariant()" :dot="$m->status->value === 'live'">
                                        {{ $m->statusLabel() }}{{ $conf ? " · Bentrok #{$conf}" : '' }}
                                    </x-ui.badge>
                                </td>
                                <td class="no-print text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        @can('edit_schedule')
                                            <button type="button" wire:click="selectMatch({{ $m->id }})" class="rounded-lg border border-[#dce3ef] bg-white px-2.5 py-1 text-[11.5px] font-bold text-[#101d3b] hover:border-[var(--blue)] hover:text-[var(--blue)] cursor-pointer">
                                                Atur
                                            </button>
                                        @endcan
                                        @if ($canResetMatches)
                                            @php $canResetRow = ! $m->is_locked && $m->hasResettableState(); @endphp
                                            <button
                                                type="button"
                                                wire:click="resetMatch({{ $m->id }})"
                                                wire:confirm="Reset Match #{{ $m->match_number }} ({{ $m->teamDisplayName('home') }} vs {{ $m->teamDisplayName('away') }})? Skor, penalti, timer, seluruh kejadian, dan pengesahan akan dikembalikan ke 0:0."
                                                @disabled(! $canResetRow)
                                                title="{{ $m->is_locked ? 'Buka kunci laporan terlebih dahulu' : ($canResetRow ? 'Reset pertandingan ke kondisi awal' : 'Pertandingan masih dalam kondisi awal') }}"
                                                class="inline-flex items-center gap-1 rounded-lg border border-[#fecdd3] bg-[#fff1f2] px-2.5 py-1 text-[11.5px] font-bold text-[#be2c38] hover:bg-[#ffe4e6] disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
                                            >
                                                <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                                <span>Reset</span>
                                            </button>
                                        @endif
                                        <a href="{{ route('admin.live', ['match' => $m->match_number]) }}" class="rounded-lg bg-[#edf2ff] px-2.5 py-1 text-[11.5px] font-extrabold text-[#284ec7] hover:bg-[#dce6ff]">
                                            Live →
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-[#64748b]">Tidak ada pertandingan sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-5">
                @if ($calendarDays->isEmpty())
                    <x-ui.alert>Belum ada pertandingan bertanggal sesuai filter.</x-ui.alert>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                        @foreach ($calendarDays as $day => $dayMatches)
                            <div class="rounded-xl border border-[#e4e9f2] bg-[#fafcff] p-3.5">
                                <div class="flex items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-[#e6ecf5]">
                                    <span class="font-extrabold text-xs text-[#101d3b]">
                                        {{ \Carbon\Carbon::parse($day)->translatedFormat('D, d M Y') }}
                                    </span>
                                    <x-ui.badge variant="navy">{{ $dayMatches->count() }} laga</x-ui.badge>
                                </div>
                                <div class="space-y-2">
                                    @foreach ($dayMatches->sortBy('start_time') as $m)
                                        <button type="button" wire:click="selectMatch({{ $m->id }})"
                                                class="w-full text-left rounded-xl border border-[#dce4f2] bg-white hover:border-[var(--blue)] hover:bg-[#f4f7ff] px-3 py-2.5 text-[11.5px] transition-colors cursor-pointer">
                                            <div class="flex items-center justify-between gap-2 font-extrabold text-[#101d3b] tabular-nums">
                                                <span>#{{ $m->match_number }} · {{ $m->start_time ?: '—' }}</span>
                                                <span class="text-[10.5px] font-semibold text-[#64748b] truncate">{{ $m->venue ?: 'Venue —' }}</span>
                                            </div>
                                            <div class="font-semibold text-[#334155] truncate mt-1">
                                                {{ $m->teamDisplayName('home') }} vs {{ $m->teamDisplayName('away') }}
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </x-ui.card>
</div>
