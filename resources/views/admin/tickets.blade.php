<x-layouts.admin
    title="Booking Tiket Fisik"
    eyebrow="DATA & LAYANAN · TICKETING"
    subtitle="Kelola pemesanan tiket fisik (manual transfer / e-wallet), verifikasi bukti bayar privat, dan pengambilan hari H."
>
    <div x-data="{ createOpen: {{ old('buyer_name') || $errors->any() ? 'true' : 'false' }} }" class="space-y-4 sm:space-y-6 mb-5 sm:mb-6">
        {{-- Mobile Quick Action Toggle to Create Manual Booking --}}
        <div class="lg:hidden flex items-center justify-between gap-2 rounded-2xl bg-white border border-[#e4e9f2] p-3.5 shadow-[0_1px_3px_rgba(16,29,59,0.04)]">
            <div class="min-w-0">
                <div class="text-xs font-extrabold text-[#101d3b]">Loket Booking Manual</div>
                <div class="text-[11px] text-[#64748b] truncate">Buat kode BOS-... langsung di loket</div>
            </div>
            <button
                type="button"
                @click="createOpen = !createOpen"
                class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-extrabold shrink-0 cursor-pointer transition-colors"
                :class="createOpen ? 'bg-[#0e1a35] text-white' : 'bg-[var(--blue)] text-white'"
            >
                <i data-lucide="plus" class="w-3.5 h-3.5" x-show="!createOpen"></i>
                <i data-lucide="x" class="w-3.5 h-3.5" x-show="createOpen" style="display: none;"></i>
                <span x-text="createOpen ? 'Tutup' : 'Booking Baru'"></span>
            </button>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-[1.55fr_1fr] gap-4 sm:gap-6">
            <div :class="createOpen ? 'block' : 'hidden lg:block'">
            <x-ui.card title="Buat Booking Manual (Panitia)" subtitle="Tiket fisik diambil hari H mulai 2 jam sebelum laga. Kode booking BOS-... otomatis dibuat." icon="ticket-plus" divided>
            <form method="POST" action="{{ route('admin.tickets.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                <div>
                    <label class="adm-label">Nama Pemesan</label>
                    <input type="text" name="buyer_name" value="{{ old('buyer_name') }}" placeholder="Nama lengkap pemesan" required class="adm-input">
                </div>
                <div>
                    <label class="adm-label">Kontak (WA / HP)</label>
                    <input type="text" name="buyer_contact" value="{{ old('buyer_contact') }}" placeholder="08xxxxxxxxxx" required class="adm-input tabular-nums">
                </div>
                <div>
                    <label class="adm-label">Pertandingan</label>
                    <select name="match_id" required class="adm-select font-semibold">
                        @foreach ($matches as $m)
                            <option value="{{ $m->id }}">#{{ $m->match_number }} · {{ $m->phase->label() }} ({{ $m->teamDisplayName('home') }} vs {{ $m->teamDisplayName('away') }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="adm-label">Jumlah Tiket (1–20)</label>
                    <input type="number" name="quantity" min="1" max="20" value="{{ old('quantity', 1) }}" required class="adm-input font-bold tabular-nums">
                </div>
                <div>
                    <label class="adm-label">Metode Pembayaran Manual</label>
                    <select name="payment_method" class="adm-select">
                        <option value="Transfer rekening panitia">Transfer rekening panitia</option>
                        <option value="E-wallet panitia">E-wallet panitia</option>
                        <option value="Tunai di loket panitia">Tunai di loket panitia</option>
                    </select>
                </div>
                <div>
                    <label class="adm-label">Info Rekening / E-Wallet</label>
                    <input type="text" value="{{ $tournament?->payment_account_info ?: 'Belum diatur di Pengaturan' }}" disabled class="adm-input text-xs">
                </div>
                <div class="sm:col-span-2 flex justify-end pt-2 border-t border-[#edf1f7]">
                    <x-ui.button type="submit" variant="navy" class="w-full sm:w-auto">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Buat Booking Baru</span>
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
        </div>

        <x-ui.card title="Cek & Filter Kode Booking" subtitle="Cari berdasarkan kode BOS-..., nama pemesan, kontak, atau status." icon="search" divided>
            <form method="GET" action="{{ route('admin.tickets') }}" class="space-y-4">
                <div>
                    <label class="adm-label">Kode atau Nama Pemesan</label>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Contoh: BOS-..." class="adm-input">
                </div>
                <div>
                    <label class="adm-label">Status Verifikasi</label>
                    <select name="status" class="adm-select">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <x-ui.button type="submit" variant="secondary" class="flex-1 sm:flex-none">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                        <span>Cari Booking</span>
                    </x-ui.button>
                    @if ($search !== '' || $statusFilter !== '')
                        <a href="{{ route('admin.tickets') }}" class="inline-flex items-center justify-center px-3.5 py-2 rounded-[10px] border border-[#dce3ef] bg-white text-xs font-bold text-[#1e2e4f] hover:bg-[#f6f8fc]">Reset</a>
                    @endif
                </div>
            </form>
        </x-ui.card>
        </div>
    </div>

    <x-ui.card title="Daftar Booking Tiket" subtitle="Ubah dropdown status untuk memperbarui status verifikasi dan pengambilan tiket fisik." icon="ticket" :padded="false">
        {{-- Mobile / Tablet Card List (Zero Horizontal Scroll) --}}
        <div class="xl:hidden divide-y divide-[#edf1f7]">
            @forelse ($bookings as $b)
                <div class="p-4 hover:bg-[#f8faff] transition-colors space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-extrabold text-[var(--blue)]">{{ $b->booking_code }}</span>
                            <span class="rounded-md bg-[#f1f5fb] px-2 py-0.5 text-[11px] font-extrabold tabular-nums text-[#101d3b]">#{{ $b->match?->match_number }} · {{ $b->quantity }} tiket</span>
                        </div>
                        <x-ui.badge :variant="$b->status->badgeVariant()" dot>{{ $b->status->label() }}</x-ui.badge>
                    </div>
                    <div class="text-xs space-y-1">
                        <div class="font-bold text-[#101d3b]">{{ $b->buyer_name }} <span class="font-normal text-[#64748b] tabular-nums">· {{ $b->buyer_contact }}</span></div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[#475569]">
                            <span>{{ $b->payment_method }}</span>
                            @if ($b->paymentProofUrl())
                                <a href="{{ $b->paymentProofUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[var(--blue)] hover:underline">
                                    <span>Lihat bukti privat</span>
                                    <i data-lucide="external-link" class="w-3 h-3"></i>
                                </a>
                            @endif
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.tickets.status', $b) }}">
                        @csrf
                        @method('PATCH')
                        <select name="status" onchange="this.form.submit()" aria-label="Ubah status {{ $b->booking_code }}" class="adm-select adm-select-sm font-semibold">
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}" @selected($b->status === $st)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-xs text-[#64748b]">Belum ada booking tiket tercatat.</div>
            @endforelse
        </div>

        {{-- Desktop Table --}}
        <div class="hidden xl:block">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Kode &amp; Laga</th>
                        <th>Pemesan &amp; Kontak</th>
                        <th class="text-center">Qty</th>
                        <th>Metode &amp; Bukti</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $b)
                        <tr>
                            <td class="whitespace-nowrap">
                                <div class="font-mono font-extrabold text-[var(--blue)]">{{ $b->booking_code }}</div>
                                <div class="text-[11px] font-bold tabular-nums text-[#64748b]">Match #{{ $b->match?->match_number }}</div>
                            </td>
                            <td>
                                <div class="font-bold text-[#101d3b]">{{ $b->buyer_name }}</div>
                                <div class="text-[11.5px] tabular-nums text-[#64748b]">{{ $b->buyer_contact }}</div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <span class="inline-flex items-center justify-center min-w-[28px] rounded-lg bg-[#f1f5fb] px-2 py-0.5 font-extrabold tabular-nums text-[#101d3b]">
                                    {{ $b->quantity }}
                                </span>
                            </td>
                            <td>
                                <div class="font-medium text-[#334155]">{{ $b->payment_method }}</div>
                                @if ($b->paymentProofUrl())
                                    <a href="{{ $b->paymentProofUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[var(--blue)] hover:underline mt-0.5">
                                        <span>Lihat bukti privat</span>
                                        <i data-lucide="external-link" class="w-3 h-3"></i>
                                    </a>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <x-ui.badge :variant="$b->status->badgeVariant()" dot>{{ $b->status->label() }}</x-ui.badge>
                                    <form method="POST" action="{{ route('admin.tickets.status', $b) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()" aria-label="Ubah status {{ $b->booking_code }}" class="adm-select adm-select-sm w-44 font-semibold">
                                            @foreach ($statuses as $st)
                                                <option value="{{ $st->value }}" @selected($b->status === $st)>{{ $st->label() }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-[#64748b]">Belum ada booking tiket tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (method_exists($bookings, 'links') && $bookings->hasPages())
            <div class="px-5 py-3.5 border-t border-[#edf1f7]">{{ $bookings->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.admin>
