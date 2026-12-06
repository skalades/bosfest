<x-layouts.admin
    title="Audit Log & Backup"
    eyebrow="SUPER ADMIN · KEAMANAN & INTEGRITAS DATA"
    subtitle="Jejak permanen seluruh perubahan operasional panitia dan pusat unduhan snapshot JSON turnamen."
>
    <x-slot:headerActions>
        <a href="{{ route('admin.audit.backup') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#101d3b] hover:bg-[#192b54] text-white px-4 py-2 text-xs font-extrabold transition-colors shadow-xs">
            <i data-lucide="download" class="w-4 h-4"></i>
            <span>Unduh Snapshot JSON</span>
        </a>
    </x-slot:headerActions>

    {{-- Top Telemetry Strip --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4 mb-5 sm:mb-6">
        <x-ui.stat-card label="Total Jejak Audit" :value="$totalLogs" hint="Tersimpan permanen di database" icon="history" accent="navy" />
        <x-ui.stat-card label="Aktivitas Hari Ini" :value="$todayLogs" hint="{{ now()->translatedFormat('d M Y') }}" icon="activity" accent="blue" />
        <x-ui.stat-card label="Format Snapshot" value="JSON" hint="Turnamen, 36 tim, 36 laga, tiket & konten" icon="database-backup" accent="emerald" :href="route('admin.audit.backup')" class="col-span-2 sm:col-span-1" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-[1.7fr_1fr] gap-6">
        {{-- Audit Log Table & Filters --}}
        <x-ui.card title="Riwayat Aktivitas Operasional" subtitle="Menampilkan setiap aksi penjadwalan, skor, pengesahan, RBAC, dan pengaturan." icon="scroll-text" :padded="false">
            <div class="px-5 py-3.5 border-b border-[#edf1f7] bg-[#fafcff]">
                <form method="GET" action="{{ route('admin.audit') }}" class="flex flex-wrap items-center gap-2.5">
                    <div class="relative flex-1 min-w-[200px]">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-[#94a3b8] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input type="search" name="q" value="{{ $search }}" placeholder="Cari aktivitas, nama aktor, atau IP..." class="adm-input adm-input-sm pl-8">
                    </div>
                    <select name="role" class="adm-select adm-select-sm w-44 font-semibold">
                        <option value="">Semua Peran</option>
                        @foreach ($availableRoles as $rName)
                            <option value="{{ $rName }}" @selected($roleFilter === $rName)>{{ $rName }}</option>
                        @endforeach
                    </select>
                    <x-ui.button type="submit" size="sm" variant="secondary">Filter</x-ui.button>
                    @if ($search !== '' || $roleFilter !== '')
                        <a href="{{ route('admin.audit') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#dce3ef] bg-white text-xs font-bold text-[#475569] hover:text-[#101d3b]">Reset</a>
                    @endif
                </form>
            </div>

            <div class="divide-y divide-[#edf1f7]">
                @forelse ($logs as $log)
                    <div class="px-5 py-3.5 flex items-start gap-3.5 hover:bg-[#f8faff] transition-colors">
                        <div class="w-8 h-8 rounded-xl bg-[#edf1f9] text-[#101d3b] grid place-items-center text-[11px] font-extrabold shrink-0 mt-0.5">
                            {{ mb_strtoupper(mb_substr($log->actor_name ?: 'SI', 0, 2)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <p class="text-[13px] font-bold text-[#101d3b] leading-snug break-words">{{ $log->action }}</p>
                                <span class="text-[11px] font-semibold text-[#64748b] tabular-nums shrink-0" title="{{ $log->created_at->format('d M Y H:i:s') }}">
                                    {{ $log->created_at->format('d M Y · H:i:s') }}
                                </span>
                            </div>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] text-[#64748b]">
                                <span class="font-bold text-[#334155]">{{ $log->actor_name ?: 'Sistem' }}</span>
                                @if ($log->role_name)
                                    <x-ui.badge variant="neutral">{{ $log->role_name }}</x-ui.badge>
                                @endif
                                @if ($log->ip_address)
                                    <span class="font-mono text-[10.5px] rounded bg-[#f1f5f9] px-1.5 py-0.5 text-[#475569]">IP {{ $log->ip_address }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center text-xs text-[#64748b]">
                        Belum ada aktivitas audit yang cocok dengan filter.
                    </div>
                @endforelse
            </div>

            @if (method_exists($logs, 'links') && $logs->hasPages())
                <div class="px-5 py-3.5 border-t border-[#edf1f7]">{{ $logs->links() }}</div>
            @endif
        </x-ui.card>

        {{-- Backup Snapshot Center --}}
        <div class="space-y-6">
            <x-ui.card title="Backup Snapshot Data" subtitle="Ekspor penuh kondisi turnamen saat ini dalam format JSON terstruktur." icon="hard-drive-download" divided>
                <div class="space-y-4">
                    <div class="rounded-xl border border-[#e6ecf5] bg-[#fafcff] p-4 space-y-2 text-xs">
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-[#64748b] mb-2">Cakupan Isi Snapshot</div>
                        @foreach ([
                            'Konfigurasi & identitas turnamen aktif',
                            '36 tim peserta, 432 pemain & 108 official',
                            '36 pertandingan, skor, kejadian & riwayat pemenang',
                            'Papan nilai Best Supporter (7 kategori)',
                            'Seluruh data booking tiket, berita & galeri',
                        ] as $item)
                            <div class="flex items-start gap-2 text-[#334155]">
                                <i data-lucide="check" class="w-3.5 h-3.5 text-[#168b67] shrink-0 mt-0.5"></i>
                                <span>{{ $item }}</span>
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('admin.audit.backup') }}" class="inline-flex items-center justify-center gap-2 w-full rounded-xl bg-[var(--blue)] text-white px-4 py-3 text-sm font-extrabold hover:opacity-95 transition-opacity shadow-xs">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>Unduh Snapshot JSON (.json)</span>
                    </a>

                    <x-ui.alert>
                        Untuk backup otomatis terjadwal tingkat server di VPS aaPanel, gunakan cron MySQL dump harian pada panduan di <code class="font-mono font-bold">deploy/aapanel/</code>.
                    </x-ui.alert>
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.admin>
