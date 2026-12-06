<div class="space-y-4 sm:space-y-5" x-data="{ expandedIdx: {{ isset($ranked[0]) ? $ranked[0]['index'] : 0 }} }">
    {{-- =====================================================================
         DEDICATED MOBILE SCORING UI (< lg)
         ===================================================================== --}}
    <div class="lg:hidden space-y-4">
        {{-- Mobile Status & Action Control Card --}}
        <div class="rounded-2xl bg-white border border-[#e4e9f2] p-4 shadow-[0_1px_3px_rgba(16,29,59,0.04)] space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <x-ui.badge :variant="$isDirty ? 'warning' : ($isPublished ? 'success' : 'neutral')" dot>
                    @if ($isDirty)
                        Perubahan belum disimpan
                    @elseif ($isPublished)
                        Dipublikasikan
                    @else
                        Draf Internal
                    @endif
                </x-ui.badge>
                <span class="text-[11px] font-extrabold text-[#64748b] tabular-nums">{{ count($rows) }} sekolah</span>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <x-ui.button size="sm" variant="secondary" wire:click="addRow" class="w-full min-h-[42px]">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Sekolah</span>
                </x-ui.button>
                <x-ui.button size="sm" variant="navy" wire:click="saveDraft" wire:loading.attr="disabled" class="w-full min-h-[42px]">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Draf</span>
                </x-ui.button>
                <x-ui.button size="sm" variant="success" wire:click="togglePublish"
                             wire:confirm="{{ $isPublished ? 'Tarik publikasi Best Supporter dari Portal Publik?' : 'Setujui dan publikasikan peringkat Best Supporter ke Portal Publik?' }}"
                             class="w-full min-h-[42px]">
                    <i data-lucide="globe" class="w-4 h-4"></i>
                    <span>{{ $isPublished ? 'Tarik Publikasi' : 'Publikasikan' }}</span>
                </x-ui.button>
                <x-ui.button size="sm" variant="light" wire:click="resetAllScores"
                             wire:confirm="Kosongkan seluruh nilai kategori ke 0? Nama sekolah tetap tersimpan."
                             class="w-full min-h-[42px]">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span>Reset Nilai</span>
                </x-ui.button>
            </div>
        </div>

        {{-- Horizontal Snap Podium Strip --}}
        <div class="flex gap-2.5 overflow-x-auto no-scrollbar snap-x snap-mandatory -mx-3.5 px-3.5 pb-1">
            @foreach ($topThree as $pos => $item)
                @php
                    $rankBorder = match ($pos) {
                        0 => 'border-[#f3d18a] bg-[#fffcf2]',
                        1 => 'border-[#cbd5e1] bg-[#f8fafc]',
                        default => 'border-[#e6c7b2] bg-[#fff9f5]',
                    };
                    $rankChip = match ($pos) {
                        0 => 'bg-[#fef3c7] text-[#92400e]',
                        1 => 'bg-[#e2e8f0] text-[#334155]',
                        default => 'bg-[#ffedd5] text-[#9a3412]',
                    };
                @endphp
                <div class="snap-start shrink-0 w-[72vw] max-w-[260px] rounded-2xl border p-3.5 {{ $rankBorder }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider {{ $rankChip }}">
                            Peringkat #{{ $pos + 1 }}
                        </span>
                        <span class="text-base font-extrabold tabular-nums text-[#101d3b]">
                            {{ $item['total'] }} <span class="text-[10.5px] font-semibold text-[#64748b]">pts</span>
                        </span>
                    </div>
                    <div class="text-sm font-extrabold text-[#101d3b] mt-2 truncate">
                        {{ $item['row']['school_name'] ?: 'Nama sekolah belum diisi' }}
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Touch-Friendly Expandable School Scoring Cards --}}
        <div class="space-y-3">
            @foreach ($ranked as $rankPos => $entry)
                @php $idx = $entry['index']; @endphp
                <div
                    wire:key="sup-mob-row-{{ $idx }}"
                    class="rounded-2xl bg-white border border-[#e4e9f2] shadow-[0_1px_3px_rgba(16,29,59,0.04)] overflow-hidden"
                >
                    {{-- Card Header: Rank + School Name + Live Total + Toggle --}}
                    <div class="p-3.5 flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl {{ $rankPos === 0 ? 'bg-[#fef3c7] text-[#92400e]' : ($rankPos === 1 ? 'bg-[#e2e8f0] text-[#334155]' : ($rankPos === 2 ? 'bg-[#ffedd5] text-[#9a3412]' : 'bg-[#f1f5fb] text-[#101d3b]')) }} grid place-items-center text-xs font-extrabold tabular-nums shrink-0">
                            #{{ $rankPos + 1 }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <input
                                type="text"
                                wire:model.blur="rows.{{ $idx }}.school_name"
                                placeholder="Isi nama sekolah..."
                                class="w-full rounded-xl border border-[#dce3ef] bg-[#f8fafd] focus:bg-white px-3 py-2 text-sm font-extrabold text-[#101d3b] focus:border-[#101d3b] focus:outline-none"
                            >
                        </div>

                        <button
                            type="button"
                            @click="expandedIdx = expandedIdx === {{ $idx }} ? null : {{ $idx }}"
                            class="flex items-center gap-1.5 rounded-xl bg-[#edf2ff] border border-[#d6e2ff] px-2.5 py-2 text-xs font-extrabold tabular-nums text-[var(--blue)] shrink-0 cursor-pointer active:scale-95 transition-transform"
                        >
                            <span>{{ $entry['total'] }}</span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-150" :class="expandedIdx === {{ $idx }} ? 'rotate-180' : ''"></i>
                        </button>
                    </div>

                    {{-- Expanded 7-Category Scoring Grid with +/- Steppers --}}
                    <div x-show="expandedIdx === {{ $idx }}" x-transition.opacity.duration.150ms style="display: none;" class="px-3.5 pb-4 pt-3 border-t border-[#edf1f7] bg-[#fafcff] space-y-3">
                        <div class="grid grid-cols-2 gap-2.5">
                            @foreach ($categories as $catKey => $catLabel)
                                <div class="rounded-xl bg-white border border-[#e4e9f2] p-2.5">
                                    <label class="block text-[10.5px] font-extrabold text-[#475569] truncate mb-1.5" title="{{ $catLabel }}">
                                        {{ $catLabel }}
                                    </label>
                                    <div class="flex items-center gap-1">
                                        <button
                                            type="button"
                                            wire:click="adjustScore({{ $idx }}, '{{ $catKey }}', -1)"
                                            aria-label="Kurangi {{ $catLabel }}"
                                            class="w-9 h-9 rounded-lg border border-[#dce3ef] bg-[#f8fafd] text-[#101d3b] font-extrabold text-base grid place-items-center active:scale-95 shrink-0 cursor-pointer"
                                        >−</button>
                                        <input
                                            type="number"
                                            min="0"
                                            step="1"
                                            wire:model.blur="rows.{{ $idx }}.{{ $catKey }}"
                                            class="w-full min-w-0 h-9 text-center rounded-lg border border-[#d7e0ec] px-1 text-sm font-extrabold tabular-nums text-[#101d3b] bg-white focus:border-[#101d3b] focus:outline-none"
                                        >
                                        <button
                                            type="button"
                                            wire:click="adjustScore({{ $idx }}, '{{ $catKey }}', 1)"
                                            aria-label="Tambah {{ $catLabel }}"
                                            class="w-9 h-9 rounded-lg border border-[#d6e2ff] bg-[#edf2ff] text-[#284ec7] font-extrabold text-base grid place-items-center active:scale-95 shrink-0 cursor-pointer"
                                        >+</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#edf1f7]">
                            <span class="text-xs font-bold text-[#64748b]">
                                Total Skor: <strong class="text-[#101d3b] tabular-nums">{{ $entry['total'] }} poin</strong>
                            </span>
                            <button
                                type="button"
                                wire:click="removeRow({{ $idx }})"
                                wire:confirm="Hapus sekolah ini dari daftar penilaian?"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-[#fecdd3] bg-[#fff1f2] text-[#be2c38] px-3 py-1.5 text-xs font-bold active:scale-95 cursor-pointer"
                            >
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                <span>Hapus Baris</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- =====================================================================
         DESKTOP SPREADSHEET UI (lg+)
         ===================================================================== --}}
    <div class="hidden lg:block">
        <x-ui.card
            title="Penilaian Best Supporter"
            subtitle="Nilai 7 kategori diisi manual; total & ranking dihitung otomatis. Publikasikan agar tampil di Portal Publik."
            icon="award"
            divided
        >
            <x-slot:actions>
                <x-ui.button size="sm" variant="secondary" wire:click="addRow">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Tambah Baris</span>
                </x-ui.button>
                <x-ui.button size="sm" variant="navy" wire:click="saveDraft" wire:loading.attr="disabled">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span>Simpan Draf</span>
                </x-ui.button>
                <x-ui.button size="sm" variant="light" wire:click="resetAllScores" wire:confirm="Kosongkan seluruh nilai kategori ke 0? Nama sekolah tetap tersimpan.">
                    Reset Nilai
                </x-ui.button>
                <x-ui.button size="sm" variant="success" wire:click="togglePublish"
                             wire:confirm="{{ $isPublished ? 'Tarik publikasi Best Supporter dari Portal Publik?' : 'Setujui dan publikasikan peringkat Best Supporter ke Portal Publik?' }}">
                    {{ $isPublished ? 'Tarik Publikasi' : 'Setujui / Publikasikan' }}
                </x-ui.button>
            </x-slot:actions>

            <div class="mb-5">
                <x-ui.badge :variant="$isDirty ? 'warning' : ($isPublished ? 'success' : 'neutral')" dot>
                    @if ($isDirty)
                        Ada perubahan belum disimpan · klik Simpan Draf atau Publikasikan
                    @elseif ($isPublished)
                        Disetujui &amp; Dipublikasikan di Portal Publik
                    @else
                        Draf Internal · Belum Dipublikasikan
                    @endif
                </x-ui.badge>
            </div>

            {{-- Top 3 Podium Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
                @foreach ($topThree as $pos => $item)
                    @php
                        $rankBorder = match ($pos) {
                            0 => 'border-[#f3d18a] bg-[#fffcf2]',
                            1 => 'border-[#cbd5e1] bg-[#f8fafc]',
                            default => 'border-[#e6c7b2] bg-[#fff9f5]',
                        };
                        $rankChip = match ($pos) {
                            0 => 'bg-[#fef3c7] text-[#92400e]',
                            1 => 'bg-[#e2e8f0] text-[#334155]',
                            default => 'bg-[#ffedd5] text-[#9a3412]',
                        };
                    @endphp
                    <div class="rounded-2xl border p-4 {{ $rankBorder }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10.5px] font-extrabold tracking-wider uppercase {{ $rankChip }}">
                                Peringkat #{{ $pos + 1 }}
                            </span>
                            <span class="text-lg font-extrabold tabular-nums text-[#101d3b]">{{ $item['total'] }} <span class="text-[11px] font-semibold text-[#64748b]">pts</span></span>
                        </div>
                        <div class="text-[15px] font-extrabold text-[#101d3b] mt-2.5 truncate">
                            {{ $item['row']['school_name'] ?: 'Nama sekolah belum diisi' }}
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Editable Sticky Spreadsheet Grid --}}
            <div class="supporter-scroll">
                <table class="supporter-grid">
                    <thead>
                        <tr>
                            <th class="w-14">Rank</th>
                            <th class="min-w-[200px] text-left">Nama Sekolah</th>
                            @foreach ($categories as $label)
                                <th>{{ $label }}</th>
                            @endforeach
                            <th>Total</th>
                            <th class="w-20">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ranked as $rankPos => $entry)
                            @php $idx = $entry['index']; @endphp
                            <tr wire:key="sup-row-{{ $idx }}">
                                <td class="font-extrabold tabular-nums text-[#101d3b]">{{ $rankPos + 1 }}</td>
                                <td class="text-left">
                                    <input type="text" wire:model.blur="rows.{{ $idx }}.school_name"
                                           placeholder="Isi nama sekolah"
                                           class="w-full min-w-[180px] rounded-lg border border-[#d7e0ec] px-2.5 py-1.5 text-xs font-bold text-[#101d3b] bg-white focus:border-[#101d3b] focus:outline-none">
                                </td>
                                @foreach (array_keys($categories) as $catKey)
                                    <td>
                                        <input type="number" min="0" step="1" wire:model.blur="rows.{{ $idx }}.{{ $catKey }}"
                                               class="w-16 text-center rounded-lg border border-[#d7e0ec] px-1.5 py-1.5 text-xs font-bold tabular-nums text-[#101d3b] bg-white focus:border-[#101d3b] focus:outline-none">
                                    </td>
                                @endforeach
                                <td class="font-extrabold tabular-nums text-[var(--blue)] text-sm">{{ $entry['total'] }}</td>
                                <td>
                                    <button type="button" wire:click="removeRow({{ $idx }})"
                                            class="rounded-lg border border-[#fecdd3] bg-[#fff1f2] text-[#be2c38] px-2.5 py-1 text-[11px] font-bold hover:bg-[#ffe4e6] cursor-pointer">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</div>
