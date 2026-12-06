<x-layouts.admin
    title="Pemain & DSP"
    eyebrow="DATA & LAYANAN · ROSTER & OFFICIAL"
    subtitle="Kelola 12 pemain (5 utama + 7 cadangan) dan 3 official per tim. DSP pertandingan dikunci otomatis saat kick-off."
>
    @if ($selectedTeam)
        @php
            $defaultPlayers = old('players', $selectedTeam->players->sortBy('order_no')->pluck('full_name')->implode("\n"));
            $defaultOfficials = old('officials', $selectedTeam->officials->sortBy('order_no')->map(fn ($o) => $o->full_name ?: $o->roleLabel().' '.$selectedTeam->name)->implode("\n"));
        @endphp

        <x-slot:headerActions>
            <form method="GET" action="{{ route('admin.players') }}" class="flex items-center gap-2 w-full sm:w-auto">
                <label for="slot-pick" class="text-xs font-bold text-[#475569] hidden sm:inline">Pilih Tim:</label>
                <select id="slot-pick" name="slot" onchange="this.form.submit()" class="adm-select adm-select-sm w-full sm:w-60 font-bold">
                    @foreach ($teams as $t)
                        <option value="{{ $t->slot_number }}" @selected($t->slot_number === $selectedTeam->slot_number)>
                            Slot {{ $t->slot_number }} · {{ $t->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </x-slot:headerActions>

        {{-- Team Identity Summary Strip --}}
        <div class="bg-white border border-[#e4e9f2] rounded-2xl p-4 sm:p-5 mb-6 flex flex-wrap items-center justify-between gap-4 shadow-[0_1px_3px_rgba(16,29,59,0.04)]">
            <div class="flex items-center gap-3.5 min-w-0">
                @if ($selectedTeam->logoUrl())
                    <img src="{{ $selectedTeam->logoUrl() }}" alt="Logo {{ $selectedTeam->name }}" class="w-12 h-12 object-contain rounded-xl bg-[#f8fafd] p-1 border border-[#e4e9f2] shrink-0">
                @else
                    <div class="w-12 h-12 rounded-xl bg-[#0e1a35] text-white grid place-items-center text-sm font-extrabold shrink-0">
                        {{ $selectedTeam->initials() }}
                    </div>
                @endif
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <x-ui.badge variant="info">Slot {{ $selectedTeam->slot_number }}</x-ui.badge>
                        @if ($selectedTeam->pool_number)
                            <span class="text-xs font-semibold text-[#64748b]">Pool {{ $selectedTeam->pool_number }}</span>
                        @endif
                    </div>
                    <h2 class="text-lg font-extrabold text-[#101d3b] truncate mt-0.5">{{ $selectedTeam->name }}</h2>
                </div>
            </div>

            <a href="{{ route('admin.teams') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-[#dce3ef] bg-white px-3.5 py-2 text-xs font-bold text-[#1e2e4f] hover:bg-[#f6f8fc]">
                <i data-lucide="users" class="w-3.5 h-3.5"></i>
                <span>Daftar 36 Tim</span>
            </a>
        </div>

        <x-ui.card
            title="Editor Data Tim & Susunan Roster"
            subtitle="Pastikan tepat 12 baris pemain (baris 1–5 Utama, baris 6–12 Cadangan) dan tepat 3 baris official."
            icon="contact-round"
            divided
            x-data="{
                playersText: @js($defaultPlayers),
                officialsText: @js($defaultOfficials),
                countLines(txt) {
                    return txt.split(/\r\n|\r|\n/).map(s => s.trim()).filter(Boolean).length;
                }
            }"
        >
            <form method="POST" action="{{ route('admin.teams.update', $selectedTeam) }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="adm-label">Nama Sekolah</label>
                        <input type="text" name="name" value="{{ old('name', $selectedTeam->name) }}" required @disabled(!auth()->user()->can('edit_teams')) class="adm-input font-semibold">
                    </div>
                    <div>
                        <label class="adm-label">Upload Logo Sekolah (PNG/JPG/WEBP, maks 2MB)</label>
                        <input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp" @disabled(!auth()->user()->can('edit_teams'))
                               class="adm-input text-xs py-2 file:mr-2.5 file:rounded-lg file:border-0 file:bg-[#edf2ff] file:px-2.5 file:py-1 file:text-xs file:font-bold file:text-[#284ec7]">
                    </div>
                    <div>
                        <label class="adm-label">Atau URL Logo HTTPS</label>
                        <input type="url" name="logo_url" value="{{ old('logo_url', str_starts_with((string)$selectedTeam->logo_path, 'https://') ? $selectedTeam->logo_path : '') }}" placeholder="https://..." @disabled(!auth()->user()->can('edit_teams')) class="adm-input">
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 pt-2 border-t border-[#edf1f7]">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label class="adm-label m-0">12 Nama Lengkap Pemain (1–5 Utama · 6–12 Cadangan)</label>
                            <span
                                class="text-[11px] font-extrabold tabular-nums px-2 py-0.5 rounded-full border"
                                :class="countLines(playersText) === 12 ? 'bg-[#e8f7f1] text-[#117254] border-[#c4eadb]' : 'bg-[#fef6e4] text-[#9a5b08] border-[#f4dca8]'"
                                x-text="countLines(playersText) + ' / 12 pemain'"
                            ></span>
                        </div>
                        <textarea name="players" rows="13" required @disabled(!auth()->user()->can('edit_teams')) x-model="playersText" class="adm-textarea font-mono text-xs leading-relaxed"></textarea>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <label class="adm-label m-0">3 Nama Official (Manager, Head Coach, Official)</label>
                                <span
                                    class="text-[11px] font-extrabold tabular-nums px-2 py-0.5 rounded-full border"
                                    :class="countLines(officialsText) === 3 ? 'bg-[#e8f7f1] text-[#117254] border-[#c4eadb]' : 'bg-[#fef6e4] text-[#9a5b08] border-[#f4dca8]'"
                                    x-text="countLines(officialsText) + ' / 3 official'"
                                ></span>
                            </div>
                            <textarea name="officials" rows="5" required @disabled(!auth()->user()->can('edit_teams')) x-model="officialsText" class="adm-textarea font-mono text-xs leading-relaxed"></textarea>
                        </div>

                        <div class="rounded-xl border border-[#e6ecf5] bg-[#fafcff] p-4 text-xs text-[#475569] space-y-1.5">
                            <div class="font-extrabold text-[#101d3b]">Format Penulisan Baris</div>
                            <p>• Baris <strong>1–5</strong> otomatis ditandai sebagai <strong>Pemain Utama</strong>.</p>
                            <p>• Baris <strong>6–12</strong> otomatis ditandai sebagai <strong>Pemain Cadangan</strong>.</p>
                            <p>• Baris Official berurutan: <strong>1. Manager</strong>, <strong>2. Head Coach</strong>, <strong>3. Official</strong>.</p>
                        </div>

                        @can('edit_teams')
                            <div class="pt-1">
                                <x-ui.button type="submit" variant="navy" size="lg" class="w-full sm:w-auto">
                                    <i data-lucide="save" class="w-4 h-4"></i>
                                    <span>Simpan Data Tim &amp; Roster</span>
                                </x-ui.button>
                            </div>
                        @endcan
                    </div>
                </div>
            </form>
        </x-ui.card>

        <x-ui.alert class="mt-5">
            Susunan pemain per tim dikelola di halaman ini. Catatan DSP per pertandingan dapat diisi dan disimpan melalui halaman <strong>Live Match</strong> sebelum kick-off.
        </x-ui.alert>
    @endif
</x-layouts.admin>
