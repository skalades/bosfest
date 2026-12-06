<x-layouts.admin
    title="Akun & Hak Akses"
    eyebrow="SUPER ADMIN · RBAC & PERSONEL"
    subtitle="Kelola akun panitia, peran RBAC server-side, dan penugasan nomor pertandingan untuk Operator Live Match."
>
    @php
        $roleDescriptions = [
            'super_admin' => 'Akses penuh seluruh modul, akun, pengaturan & audit',
            'admin' => 'Jadwal, tim, tiket, supporter, berita & galeri',
            'match_commissioner' => 'Pengesahan skor, DSP, kunci laporan & statistik',
            'operator_live_match' => 'Timer lapangan, gol, kartu & laga ditugaskan',
        ];
        $roleAccents = [
            'super_admin' => 'navy',
            'admin' => 'blue',
            'match_commissioner' => 'emerald',
            'operator_live_match' => 'amber',
        ];
        $roleCounts = collect($roles)->mapWithKeys(fn ($r) => [
            $r->value => $users->filter(fn ($u) => $u->getRoleNames()->first() === $r->value)->count(),
        ]);
        $matchRange = $matches->isNotEmpty()
            ? $matches->min('match_number').'–'.$matches->max('match_number')
            : '109–144';
    @endphp

    <x-slot:headerActions>
        <x-ui.badge variant="navy" dot>{{ $users->count() }} Akun Terdaftar</x-ui.badge>
    </x-slot:headerActions>

    {{-- Role Distribution KPI Strip (Compact 2x2 on Mobile) --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-5 sm:mb-6">
        @foreach ($roles as $r)
            <x-ui.stat-card
                :label="$r->label()"
                :value="$roleCounts[$r->value] ?? 0"
                :hint="$roleDescriptions[$r->value] ?? ''"
                :accent="$roleAccents[$r->value] ?? 'blue'"
                :icon="match ($r->value) {
                    'super_admin' => 'shield-check',
                    'admin' => 'briefcase',
                    'match_commissioner' => 'badge-check',
                    default => 'radio',
                }"
            />
        @endforeach
    </div>

    {{-- Create Account + Shift Notes (Collapsible on Mobile) --}}
    <div x-data="{ accountFormsOpen: {{ old('name') || $errors->any() ? 'true' : 'false' }} }" class="space-y-4 mb-5 sm:mb-6">
        <div class="lg:hidden flex items-center justify-between gap-2 rounded-2xl bg-white border border-[#e4e9f2] p-3.5 shadow-[0_1px_3px_rgba(16,29,59,0.04)]">
            <div class="min-w-0">
                <div class="text-xs font-extrabold text-[#101d3b]">Kelola Personel &amp; Memo Shift</div>
                <div class="text-[11px] text-[#64748b] truncate">Tambah akun panitia baru atau catatan shift</div>
            </div>
            <button
                type="button"
                @click="accountFormsOpen = !accountFormsOpen"
                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-extrabold shrink-0 cursor-pointer transition-colors"
                :class="accountFormsOpen ? 'bg-[#0e1a35] text-white' : 'bg-[var(--blue)] text-white'"
            >
                <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                <span x-text="accountFormsOpen ? 'Tutup' : 'Tambah / Memo'"></span>
            </button>
        </div>

        <div :class="accountFormsOpen ? 'grid' : 'hidden lg:grid'" class="grid-cols-1 xl:grid-cols-[1.45fr_1fr] gap-4 sm:gap-6">
        <x-ui.card title="Tambah Akun Panitia Baru" subtitle="Password wajib minimal 8 karakter berisi huruf dan angka." icon="user-plus" divided>
            <form method="POST" action="{{ route('admin.accounts.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4" x-data="{ showPw: false }">
                @csrf
                <div>
                    <label class="adm-label">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: Ahmad Fauzi" required class="adm-input">
                </div>
                <div>
                    <label class="adm-label">Email Panitia</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@bosfest.local" required class="adm-input">
                </div>
                <div>
                    <label class="adm-label">Kata Sandi</label>
                    <div class="relative">
                        <input :type="showPw ? 'text' : 'password'" name="password" minlength="8" placeholder="Min. 8 karakter (huruf + angka)" required class="adm-input pr-10">
                        <button type="button" @click="showPw = !showPw" class="absolute right-2 top-1/2 -translate-y-1/2 w-7 h-7 rounded-lg grid place-items-center text-[#64748b] hover:text-[#101d3b] hover:bg-[#f1f5f9] cursor-pointer" title="Tampilkan/sembunyikan sandi">
                            <i data-lucide="eye" x-show="!showPw" class="w-4 h-4"></i>
                            <i data-lucide="eye-off" x-show="showPw" style="display: none;" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="adm-label">Peran RBAC</label>
                    <select name="role" class="adm-select font-semibold">
                        @foreach ($roles as $r)
                            <option value="{{ $r->value }}" @selected(old('role') === $r->value)>{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 flex items-center justify-between gap-3 pt-2 border-t border-[#edf1f7]">
                    <p class="text-[11.5px] text-[#64748b]">Akun baru otomatis aktif dan tercatat pada Audit Log.</p>
                    <x-ui.button type="submit" variant="navy">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Buat Akun Panitia</span>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Catatan Penugasan Personel" subtitle="Memo internal pembagian shift lapangan, wasit, atau PIC." icon="notebook-pen" divided>
            <form method="POST" action="{{ route('admin.accounts.note') }}" class="space-y-3.5">
                @csrf
                @method('PUT')
                <textarea name="accounts_note" rows="5" placeholder="Contoh: Shift Pagi (08:00–12:00) Operator 1 pegang #109–#114..."
                          class="adm-textarea">{{ old('accounts_note', $tournament?->accounts_note) }}</textarea>
                <div class="flex items-center justify-end">
                    <x-ui.button type="submit" variant="secondary">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i>
                        <span>Simpan Catatan</span>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
        </div>
    </div>

    {{-- Staff Directory & Match Assignments --}}
    <x-ui.card
        title="Daftar Akun Panitia & Penugasan Laga Operator"
        subtitle="Ubah peran RBAC atau tetapkan nomor pertandingan ({{ $matchRange }}) khusus akun Operator Live Match."
        icon="users-round"
        :padded="false"
        x-data="{ query: '', roleFilter: 'all' }"
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <div class="relative flex-1 sm:flex-none min-w-[180px]">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-[#94a3b8] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="search" x-model="query" placeholder="Cari nama / email..." class="adm-input adm-input-sm pl-8 w-full sm:w-52">
                </div>
                <div class="adm-segmented w-full sm:w-auto">
                    <button type="button" @click="roleFilter = 'all'" :class="roleFilter === 'all' ? 'is-active' : ''" class="adm-segmented-btn">Semua</button>
                    @foreach ($roles as $r)
                        <button type="button" @click="roleFilter = '{{ $r->value }}'" :class="roleFilter === '{{ $r->value }}' ? 'is-active' : ''" class="adm-segmented-btn">
                            {{ str_replace(' Live Match', '', $r->label()) }}
                        </button>
                    @endforeach
                </div>
            </div>
        </x-slot:actions>

        <div class="hidden xl:grid xl:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1.25fr)] gap-4 px-5 py-2.5 bg-[#f8fafd] border-b border-[#e4e9f2] text-[10.5px] font-extrabold tracking-[0.07em] uppercase text-[#64748b]">
            <div>Personel</div>
            <div>Peran RBAC</div>
            <div>Penugasan Laga Operator ({{ $matchRange }})</div>
        </div>

        <div class="divide-y divide-[#edf1f7]">
            @foreach ($users as $u)
                @php
                    $currentRole = $u->getRoleNames()->first() ?? '';
                    $assignedNumbers = $u->assignedMatches->pluck('match_number')->sort()->values();
                    $assignedStr = $assignedNumbers->implode(', ');
                    $isSelf = $u->id === auth()->id();
                    $searchHaystack = mb_strtolower($u->name.' '.$u->email.' '.$currentRole);
                @endphp
                <div
                    x-show="(roleFilter === 'all' || roleFilter === '{{ $currentRole }}') && (query.trim() === '' || '{{ addslashes($searchHaystack) }}'.includes(query.trim().toLowerCase()))"
                    class="px-4 sm:px-5 py-4 hover:bg-[#f8faff] transition-colors grid grid-cols-1 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1.25fr)] gap-3.5 xl:gap-4 xl:items-center"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full {{ $currentRole === 'super_admin' ? 'bg-[#101d3b] text-white' : 'bg-[#edf2ff] text-[var(--blue)]' }} grid place-items-center text-xs font-extrabold shrink-0">
                            {{ $u->initials() }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-extrabold text-[13px] text-[#101d3b] truncate">{{ $u->name }}</span>
                                @if ($isSelf)
                                    <x-ui.badge variant="info">Anda</x-ui.badge>
                                @endif
                            </div>
                            <div class="text-[11.5px] text-[#64748b] truncate">{{ $u->email }}</div>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <label class="xl:hidden adm-label">Peran RBAC</label>
                        <form method="POST" action="{{ route('admin.accounts.role', $u) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="role" class="adm-select adm-select-sm flex-1 min-w-0 font-bold">
                                @foreach ($roles as $r)
                                    <option value="{{ $r->value }}" @selected($currentRole === $r->value)>{{ $r->label() }}</option>
                                @endforeach
                            </select>
                            <x-ui.button type="submit" size="sm" variant="light" class="shrink-0" onclick="return confirm('Ubah peran RBAC untuk {{ addslashes($u->name) }}?')">
                                Ubah
                            </x-ui.button>
                        </form>
                    </div>

                    <div class="min-w-0">
                        <label class="xl:hidden adm-label">Penugasan Laga Operator ({{ $matchRange }})</label>
                        <form method="POST" action="{{ route('admin.accounts.assignments', $u) }}" class="space-y-1.5">
                            @csrf
                            @method('PUT')
                            <div class="flex items-center gap-2">
                                <input
                                    type="text"
                                    name="match_numbers"
                                    value="{{ $assignedStr }}"
                                    placeholder="Contoh: 109, 110, 111"
                                    class="adm-input adm-input-sm flex-1 min-w-0 tabular-nums"
                                >
                                <x-ui.button type="submit" size="sm" variant="secondary" class="shrink-0">Simpan</x-ui.button>
                            </div>
                            @if ($assignedNumbers->isNotEmpty())
                                <div class="flex flex-wrap items-center gap-1">
                                    @foreach ($assignedNumbers->take(8) as $num)
                                        <span class="inline-flex items-center rounded-md bg-[#f1f5fb] border border-[#dce4f0] px-1.5 py-0.5 text-[10px] font-extrabold tabular-nums text-[#334155]">#{{ $num }}</span>
                                    @endforeach
                                    @if ($assignedNumbers->count() > 8)
                                        <span class="text-[10.5px] font-bold text-[#64748b]">+{{ $assignedNumbers->count() - 8 }} lagi</span>
                                    @endif
                                </div>
                            @elseif ($currentRole === 'operator_live_match')
                                <p class="text-[10.5px] text-[#a86408] font-semibold">Belum ada nomor laga ditugaskan</p>
                            @else
                                <p class="text-[10.5px] text-[#94a3b8]">Akses semua laga sesuai peran</p>
                            @endif
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>
</x-layouts.admin>
