<x-layouts.admin
    title="Tim & Peserta (36 Besar)"
    eyebrow="DATA & LAYANAN · PESERTA"
    subtitle="Daftar seluruh 36 tim lolos STM CUP 2026 beserta slot bagan knockout, roster pemain, dan kelengkapan official."
>
    @php
        $pools = $teams->pluck('pool_number')->filter()->unique()->sort()->values();
    @endphp

    <x-slot:headerActions>
        <x-ui.badge variant="info">12 Pemain + 3 Official / Tim</x-ui.badge>
    </x-slot:headerActions>

    <x-ui.card
        title="Daftar 36 Tim Peserta"
        subtitle="Klik Kelola Pemain untuk memperbarui nama sekolah, logo, daftar 12 pemain, dan 3 official."
        icon="users"
        :padded="false"
        x-data="{ q: '', pool: 'all' }"
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <div class="relative flex-1 sm:flex-none min-w-[160px]">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-[#94a3b8] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="search" x-model="q" placeholder="Cari sekolah / slot..." class="adm-input adm-input-sm pl-8 w-full sm:w-56">
                </div>
                @if ($pools->isNotEmpty())
                    <select x-model="pool" class="adm-select adm-select-sm w-32 sm:w-36 font-semibold shrink-0">
                        <option value="all">Semua Pool</option>
                        @foreach ($pools as $poolNo)
                            <option value="{{ $poolNo }}">Pool {{ $poolNo }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
        </x-slot:actions>

        {{-- Mobile / Small Screen Card List (Zero Horizontal Scroll) --}}
        <div class="md:hidden divide-y divide-[#edf1f7]">
            @foreach ($teams as $t)
                @php
                    $officialFilled = $t->officials->pluck('full_name')->filter()->count();
                    $haystack = mb_strtolower('slot '.$t->slot_number.' '.$t->name.' pool '.($t->pool_number ?? ''));
                @endphp
                <div
                    x-show="(pool === 'all' || pool === '{{ $t->pool_number }}') && (q.trim() === '' || '{{ addslashes($haystack) }}'.includes(q.trim().toLowerCase()))"
                    class="p-4 hover:bg-[#f8faff] transition-colors space-y-2.5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            @if ($t->logoUrl())
                                <img src="{{ $t->logoUrl() }}" alt="Logo {{ $t->name }}" class="w-8 h-8 rounded-lg object-contain bg-[#f8fafd] border border-[#e4e9f2] p-0.5 shrink-0">
                            @else
                                <span class="w-8 h-8 rounded-lg bg-[#edf1f9] text-[#101d3b] grid place-items-center text-[10.5px] font-extrabold shrink-0">{{ $t->initials() }}</span>
                            @endif
                            <div class="min-w-0">
                                <div class="font-extrabold text-[13px] text-[#101d3b] truncate">{{ $t->name }}</div>
                                <div class="text-[11px] font-semibold text-[#64748b]">Slot {{ $t->slot_number }} · Pool {{ $t->pool_number ?? '—' }}</div>
                            </div>
                        </div>
                        <a href="{{ route('admin.players', ['slot' => $t->slot_number]) }}" class="inline-flex items-center gap-1 rounded-lg bg-[#edf2ff] px-2.5 py-1.5 text-xs font-extrabold text-[#284ec7] hover:bg-[#dce6ff] shrink-0">
                            <span>Kelola</span>
                            <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </a>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge :variant="$t->players_count >= 12 ? 'success' : 'warning'">{{ $t->players_count }} / 12 pemain</x-ui.badge>
                        <x-ui.badge :variant="$officialFilled >= 3 ? 'success' : 'neutral'">{{ $officialFilled }} / 3 official</x-ui.badge>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Slot</th>
                        <th>Nama Sekolah</th>
                        <th>Roster Pemain</th>
                        <th>Official</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($teams as $t)
                        @php
                            $officialFilled = $t->officials->pluck('full_name')->filter()->count();
                            $haystack = mb_strtolower('slot '.$t->slot_number.' '.$t->name.' pool '.($t->pool_number ?? ''));
                        @endphp
                        <tr x-show="(pool === 'all' || pool === '{{ $t->pool_number }}') && (q.trim() === '' || '{{ addslashes($haystack) }}'.includes(q.trim().toLowerCase()))">
                            <td class="whitespace-nowrap">
                                <span class="inline-flex items-center rounded-lg bg-[#edf2ff] px-2.5 py-1 text-xs font-extrabold tabular-nums text-[#284ec7]">
                                    Slot {{ $t->slot_number }}
                                </span>
                                <span class="block text-[10.5px] text-[#64748b] font-semibold mt-0.5">Pool {{ $t->pool_number ?? '—' }}</span>
                            </td>
                            <td>
                                <div class="flex items-center gap-3 min-w-0">
                                    @if ($t->logoUrl())
                                        <img src="{{ $t->logoUrl() }}" alt="Logo {{ $t->name }}" class="w-8 h-8 rounded-lg object-contain bg-[#f8fafd] border border-[#e4e9f2] p-0.5 shrink-0">
                                    @else
                                        <span class="w-8 h-8 rounded-lg bg-[#edf1f9] text-[#101d3b] grid place-items-center text-[10.5px] font-extrabold shrink-0">{{ $t->initials() }}</span>
                                    @endif
                                    <span class="font-extrabold text-[#101d3b]">{{ $t->name }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <x-ui.badge :variant="$t->players_count >= 12 ? 'success' : 'warning'">
                                        {{ $t->players_count }} / 12 pemain
                                    </x-ui.badge>
                                    <span class="text-[11px] text-[#64748b] hidden xl:inline">5 utama · 7 cadangan</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <x-ui.badge :variant="$officialFilled >= 3 ? 'success' : 'neutral'">
                                    {{ $officialFilled }} / 3 terisi
                                </x-ui.badge>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('admin.players', ['slot' => $t->slot_number]) }}" class="inline-flex items-center gap-1 rounded-lg bg-[#edf2ff] px-2.5 py-1 text-xs font-extrabold text-[#284ec7] hover:bg-[#dce6ff] transition-colors">
                                    <span>Kelola Pemain</span>
                                    <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-layouts.admin>
