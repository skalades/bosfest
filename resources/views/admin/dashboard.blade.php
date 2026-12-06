<x-layouts.admin
    title="Overview Turnamen"
    subtitle="Pusat kendali operasional, status publikasi, dan progres seluruh pertandingan {{ $tournament->name ?? 'STM CUP 2026' }}."
    :hide-page-header="true"
>
    @php
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('super_admin');
        $isStaffLead = $user->hasAnyRole(['super_admin', 'admin', 'match_commissioner']);
        $canResetMatches = $user->canAny(['operate_live_match', 'judge_match', 'override_winner']);
    @endphp

    {{-- Architectural Navy Command Banner --}}
    <section class="no-print relative overflow-hidden rounded-2xl bg-[#0e1a35] text-white p-4 sm:p-6 lg:p-7 mb-4 sm:mb-6 border border-[#1d2f58] shadow-[0_14px_34px_-18px_rgba(14,26,53,0.45)]">
        {{-- Subtle Architectural Court Lines --}}
        <svg viewBox="0 0 920 260" fill="none" aria-hidden="true" class="pointer-events-none absolute inset-0 w-full h-full opacity-[0.08]" preserveAspectRatio="xMidYMid slice">
            <rect x="24" y="20" width="872" height="220" stroke="#ffffff" stroke-width="1.5" />
            <line x1="460" y1="20" x2="460" y2="240" stroke="#ffffff" stroke-width="1.5" />
            <circle cx="460" cy="130" r="54" stroke="#ffffff" stroke-width="1.5" />
            <circle cx="460" cy="130" r="3" fill="#ffffff" />
            <path d="M 24 68 A 62 62 0 0 1 24 192" stroke="#ffffff" stroke-width="1.5" />
            <path d="M 896 68 A 62 62 0 0 0 896 192" stroke="#ffffff" stroke-width="1.5" />
        </svg>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="max-w-2xl">
                <div class="flex flex-wrap items-center gap-2.5 text-[11px] font-bold tracking-[0.14em] uppercase text-[#8ea8db]">
                    <span>{{ $isSuperAdmin ? 'SUPER ADMIN COMMAND CENTER' : 'PANEL OPERASIONAL PANITIA' }}</span>
                    <span class="text-white/25">•</span>
                    <span>{{ strtoupper($tournament->name ?? 'STM CUP 2026') }}</span>
                    @if ($liveCount > 0)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-red-500/20 border border-red-400/35 px-2.5 py-0.5 text-[10.5px] font-extrabold text-red-200 tracking-normal normal-case">
                            <span class="adm-live-dot"></span> {{ $liveCount }} Laga LIVE
                        </span>
                    @endif
                </div>

                <h1 class="text-xl sm:text-[28px] font-extrabold tracking-tight text-white mt-1.5 sm:mt-2 leading-tight">
                    Selamat datang, {{ $user->name }}
                </h1>
                <p class="text-xs sm:text-[13px] text-[#a9badb] mt-1 sm:mt-1.5 leading-relaxed">
                    Pantau jalannya fase knockout 36 besar, kontrol pengesahan hasil resmi, dan kelola seluruh modul turnamen secara real-time.
                </p>

                {{-- Completion Progress Strip --}}
                <div class="mt-4 sm:mt-5 max-w-md">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-semibold text-[#b8c8e6]">Progres Pengesahan Turnamen</span>
                        <span class="font-extrabold tabular-nums text-white">{{ $approvedCount }}/{{ $matchCount }} Laga ({{ $progressPercent }}%)</span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-white/12 overflow-hidden">
                        <div class="h-full rounded-full bg-[var(--blue)] transition-all duration-500" style="width: {{ $progressPercent }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Primary Quick Actions (Horizontal Snap Strip on Mobile) --}}
            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0 overflow-x-auto no-scrollbar -mx-1 px-1 pb-0.5 sm:flex-wrap sm:mx-0 sm:px-0">
                <a href="{{ route('admin.live') }}" class="inline-flex items-center gap-2 rounded-xl bg-[var(--blue)] text-white px-3.5 sm:px-4 py-2.5 text-xs font-extrabold hover:opacity-95 transition-opacity shadow-sm whitespace-nowrap shrink-0">
                    <i data-lucide="radio" class="w-4 h-4"></i>
                    <span>Buka Live Match</span>
                </a>
                <a href="{{ route('admin.schedule') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/16 border border-white/15 text-white px-3.5 sm:px-4 py-2.5 text-xs font-bold transition-colors whitespace-nowrap shrink-0">
                    <i data-lucide="calendar-days" class="w-4 h-4"></i>
                    <span>Jadwal</span>
                </a>
                @if ($isStaffLead)
                    <a href="{{ route('admin.bracket') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/16 border border-white/15 text-white px-3.5 sm:px-4 py-2.5 text-xs font-bold transition-colors whitespace-nowrap shrink-0">
                        <i data-lucide="git-branch" class="w-4 h-4"></i>
                        <span>Bracket</span>
                    </a>
                    <a href="{{ route('admin.report') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/16 border border-white/15 text-white px-3.5 sm:px-4 py-2.5 text-xs font-bold transition-colors whitespace-nowrap shrink-0">
                        <i data-lucide="printer" class="w-4 h-4"></i>
                        <span>Laporan</span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- 4 Executive KPI Cards (Compact 2x2 Grid on Mobile) --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-5 sm:mb-6">
        <x-ui.stat-card
            label="Tim Terdaftar"
            :value="$teamCount"
            hint="{{ $ticketsCount }} booking tiket · {{ $pendingTicketsCount }} perlu verifikasi"
            icon="users"
            accent="navy"
            :href="$user->can('edit_teams') ? route('admin.teams') : null"
        />
        <x-ui.stat-card
            label="Total Pertandingan"
            :value="$matchCount"
            hint="{{ $scheduledCount }} terjadwal · {{ $totalGoals }} total gol"
            icon="calendar-days"
            accent="blue"
            :href="route('admin.schedule')"
        />
        <x-ui.stat-card
            label="Sedang Berlangsung"
            :value="$liveCount"
            hint="{{ $liveCount > 0 ? 'Buka konsol Live Match sekarang' : 'Belum ada laga aktif saat ini' }}"
            icon="radio"
            :accent="$liveCount > 0 ? 'rose' : 'amber'"
            :live="$liveCount > 0"
            :href="route('admin.live')"
        />
        <x-ui.stat-card
            label="Hasil Disahkan"
            :value="$approvedCount.' / '.$matchCount"
            hint="Pemenang melaju otomatis ke bracket"
            icon="badge-check"
            accent="emerald"
            :progress="$progressPercent"
            :href="$isStaffLead ? route('admin.bracket') : null"
        />
    </div>

    {{-- Main Operations Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-[1.65fr_1fr] gap-6">
        {{-- Left Column: Match Queue & Phase Breakdown --}}
        <div class="space-y-6 min-w-0">
            <x-ui.card title="Antrean & Pertandingan Aktif" subtitle="Laga LIVE dan jadwal terdekat yang membutuhkan perhatian operasional." icon="list-checks" :padded="false">
                <x-slot:actions>
                    <a href="{{ route('admin.schedule') }}" class="inline-flex items-center gap-1 text-xs font-extrabold text-[var(--blue)] hover:underline">
                        <span>Kelola semua</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </x-slot:actions>

                <div class="divide-y divide-[#edf1f7]">
                    @forelse ($upcoming as $m)
                        <div class="px-4 sm:px-5 py-3.5 hover:bg-[#f8faff] transition-colors">
                            <div class="flex flex-col gap-2.5">
                                {{-- Row Top: Code, Phase/Schedule, Status & Action --}}
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 min-w-0">
                                        <span class="inline-flex items-center rounded-md bg-[#edf1f9] px-2 py-0.5 text-[11px] font-extrabold tabular-nums text-[#101d3b] shrink-0">
                                            #{{ $m->match_number }}
                                        </span>
                                        <span class="text-xs font-extrabold text-[#101d3b] truncate">{{ $m->phase->label() }}</span>
                                        <span class="text-[#cbd5e1] hidden sm:inline">•</span>
                                        <span class="text-[11px] text-[#64748b] tabular-nums">
                                            {{ $m->scheduled_date ? $m->scheduled_date->format('d M Y').' · '.($m->start_time ?? '—') : 'Belum dijadwalkan' }}
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <x-ui.badge :variant="$m->statusVariant()" :dot="$m->status->value === 'live'">
                                            {{ $m->statusLabel() }}
                                        </x-ui.badge>
                                        @if ($canResetMatches)
                                            @php $canResetRow = ! $m->is_locked && $m->hasResettableState(); @endphp
                                            <form
                                                method="POST"
                                                action="{{ route('admin.matches.reset', $m) }}"
                                                onsubmit="return confirm('Reset Match #{{ $m->match_number }}? Skor, penalti, timer, seluruh kejadian, dan pengesahan akan dikembalikan ke 0:0.');"
                                                class="inline-flex"
                                            >
                                                @csrf
                                                <button
                                                    type="submit"
                                                    @disabled(! $canResetRow)
                                                    title="{{ $m->is_locked ? 'Buka kunci laporan terlebih dahulu' : ($canResetRow ? 'Reset pertandingan ke kondisi awal' : 'Pertandingan masih dalam kondisi awal') }}"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-[#fecdd3] bg-[#fff1f2] px-2.5 py-1 text-xs font-bold text-[#be2c38] hover:bg-[#ffe4e6] disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer transition-colors"
                                                >
                                                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                                    <span>Reset</span>
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.live', ['match' => $m->match_number]) }}" class="inline-flex items-center gap-1 rounded-lg bg-[#edf2ff] px-2.5 py-1 text-xs font-extrabold text-[#284ec7] hover:bg-[#dce6ff] transition-colors">
                                            <span>Buka</span>
                                            <i data-lucide="arrow-right" class="w-3 h-3"></i>
                                        </a>
                                    </div>
                                </div>

                                {{-- Row Matchup: Zero Horizontal Scroll at Any Width --}}
                                <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2.5 sm:gap-3 rounded-xl bg-[#f8fafd] border border-[#edf1f7] px-3 py-2">
                                    <div class="min-w-0 text-right">
                                        <span class="block text-xs sm:text-[13px] font-bold text-[#101d3b] truncate" title="{{ $m->teamDisplayName('home') }}">
                                            {{ $m->teamDisplayName('home') }}
                                        </span>
                                    </div>
                                    <span class="inline-flex items-center justify-center min-w-[52px] rounded-lg bg-white border border-[#e2e8f2] px-2.5 py-1 text-xs font-extrabold tabular-nums text-[#101d3b] shadow-2xs shrink-0">
                                        {{ $m->home_score }} : {{ $m->away_score }}
                                    </span>
                                    <div class="min-w-0 text-left">
                                        <span class="block text-xs sm:text-[13px] font-bold text-[#101d3b] truncate" title="{{ $m->teamDisplayName('away') }}">
                                            {{ $m->teamDisplayName('away') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-10 text-center text-xs text-[#64748b]">
                            Belum ada pertandingan yang ditugaskan.
                        </div>
                    @endforelse
                </div>
            </x-ui.card>

            {{-- Phase Knockout Progress --}}
            <x-ui.card title="Progres Fase Knockout" subtitle="Ringkasan penyelesaian dan produktivitas gol per babak 36 besar." icon="git-branch" divided>
                @if ($isStaffLead)
                    <x-slot:actions>
                        <a href="{{ route('admin.statistics') }}" class="text-xs font-extrabold text-[var(--blue)] hover:underline">Statistik lengkap →</a>
                    </x-slot:actions>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    @foreach ($phaseProgress as $phase)
                        <div class="rounded-xl border border-[#e6ecf5] bg-[#fafcff] p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#101d3b] truncate">{{ $phase['label'] }}</span>
                                <span class="text-[11px] font-extrabold tabular-nums {{ $phase['percent'] === 100 && $phase['total'] > 0 ? 'text-[#147a5a]' : 'text-[#475569]' }}">
                                    {{ $phase['approved'] }}/{{ $phase['total'] }}
                                </span>
                            </div>
                            <div class="mt-2 h-1.5 w-full rounded-full bg-[#e6ecf5] overflow-hidden">
                                <div class="h-full rounded-full {{ $phase['percent'] === 100 && $phase['total'] > 0 ? 'bg-[#168b67]' : 'bg-[var(--blue)]' }}" style="width: {{ $phase['percent'] }}%"></div>
                            </div>
                            <div class="mt-2 flex items-center justify-between text-[11px] text-[#64748b] tabular-nums">
                                <span>{{ $phase['scheduled'] }} terjadwal</span>
                                <span class="font-bold text-[#334155]">{{ $phase['goals'] }} gol</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>

        {{-- Right Column: System Readiness, Audit Stream & Quick Modules --}}
        <div class="space-y-6 min-w-0">
            {{-- Operational Readiness Checklist --}}
            <x-ui.card title="Status Kesiapan Sistem" subtitle="Ringkasan publikasi dan antrean verifikasi panitia." icon="shield-check" divided>
                <div class="divide-y divide-[#edf1f7] text-xs">
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <span class="text-[#475569] font-medium">Jadwal Portal Publik</span>
                        <x-ui.badge :variant="$tournament?->schedule_published_at ? 'success' : 'warning'" dot>
                            {{ $tournament?->schedule_published_at ? 'Dipublikasikan' : 'Belum Publik' }}
                        </x-ui.badge>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <span class="text-[#475569] font-medium">Klasemen Best Supporter</span>
                        <x-ui.badge :variant="$supporterPublished ? 'success' : 'neutral'" dot>
                            {{ $supporterPublished ? 'Dipublikasikan' : 'Draf Internal' }}
                        </x-ui.badge>
                    </div>
                    @can('manage_tickets')
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#475569] font-medium">Tiket Menunggu Verifikasi</span>
                            <a href="{{ route('admin.tickets') }}" class="font-extrabold tabular-nums {{ $pendingTicketsCount > 0 ? 'text-[#a86408] hover:underline' : 'text-[#147a5a]' }}">
                                {{ $pendingTicketsCount }} booking →
                            </a>
                        </div>
                    @endcan
                    @can('manage_accounts')
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#475569] font-medium">Akun Panitia Terdaftar</span>
                            <a href="{{ route('admin.accounts') }}" class="font-extrabold tabular-nums text-[#101d3b] hover:text-[var(--blue)]">
                                {{ $staffCount }} akun →
                            </a>
                        </div>
                    @endcan
                    @can('manage_settings')
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <span class="text-[#475569] font-medium">Rekening Tiket Panitia</span>
                            <x-ui.badge :variant="$tournament?->payment_account_info ? 'success' : 'warning'">
                                {{ $tournament?->payment_account_info ? 'Terkonfigurasi' : 'Belum Diatur' }}
                            </x-ui.badge>
                        </div>
                    @endcan
                </div>
            </x-ui.card>

            {{-- Super Admin: Recent Audit Activity --}}
            @can('view_audit')
                <x-ui.card title="Aktivitas Audit Terbaru" subtitle="Jejak perubahan operasional terakhir." icon="history" divided>
                    <x-slot:actions>
                        <a href="{{ route('admin.audit') }}" class="text-xs font-extrabold text-[var(--blue)] hover:underline">Semua log →</a>
                    </x-slot:actions>

                    <div class="space-y-3">
                        @forelse ($recentLogs as $log)
                            <div class="flex items-start gap-3 pb-3 border-b border-[#edf1f7] last:border-0 last:pb-0">
                                <div class="w-7 h-7 rounded-lg bg-[#f1f5fb] text-[#101d3b] grid place-items-center text-[10px] font-extrabold shrink-0 mt-0.5">
                                    {{ mb_strtoupper(mb_substr($log->actor_name ?: 'S', 0, 2)) }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-[#101d3b] leading-snug break-words">{{ $log->action }}</p>
                                    <p class="text-[11px] text-[#64748b] mt-0.5 tabular-nums">
                                        {{ $log->actor_name ?: 'Sistem' }} · {{ $log->created_at->diffForHumans() }}
                                    </p>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[#64748b]">Belum ada aktivitas audit tercatat.</p>
                        @endforelse
                    </div>
                </x-ui.card>
            @endcan

            {{-- Quick Module Launchers --}}
            <x-ui.card title="Pintasan Modul" icon="layout-grid" divided>
                <div class="grid grid-cols-2 gap-2.5">
                    @can('edit_teams')
                        <a href="{{ route('admin.teams') }}" class="flex items-center gap-2.5 rounded-xl border border-[#e4e9f2] bg-[#fafcff] p-3 text-xs font-bold text-[#101d3b] hover:border-[var(--blue)] hover:bg-white transition-all">
                            <i data-lucide="users" class="w-4 h-4 text-[var(--blue)] shrink-0"></i>
                            <span class="truncate">36 Tim</span>
                        </a>
                    @endcan
                    @can('manage_tickets')
                        <a href="{{ route('admin.tickets') }}" class="flex items-center gap-2.5 rounded-xl border border-[#e4e9f2] bg-[#fafcff] p-3 text-xs font-bold text-[#101d3b] hover:border-[var(--blue)] hover:bg-white transition-all">
                            <i data-lucide="ticket" class="w-4 h-4 text-[var(--blue)] shrink-0"></i>
                            <span class="truncate">Booking Tiket</span>
                        </a>
                    @endcan
                    @can('manage_accounts')
                        <a href="{{ route('admin.accounts') }}" class="flex items-center gap-2.5 rounded-xl border border-[#e4e9f2] bg-[#fafcff] p-3 text-xs font-bold text-[#101d3b] hover:border-[var(--blue)] hover:bg-white transition-all">
                            <i data-lucide="shield-check" class="w-4 h-4 text-[var(--blue)] shrink-0"></i>
                            <span class="truncate">Akun RBAC</span>
                        </a>
                    @endcan
                    @can('manage_settings')
                        <a href="{{ route('admin.settings') }}" class="flex items-center gap-2.5 rounded-xl border border-[#e4e9f2] bg-[#fafcff] p-3 text-xs font-bold text-[#101d3b] hover:border-[var(--blue)] hover:bg-white transition-all">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4 text-[var(--blue)] shrink-0"></i>
                            <span class="truncate">Pengaturan</span>
                        </a>
                    @endcan
                    @can('manage_supporter')
                        <a href="{{ route('admin.supporter') }}" class="flex items-center gap-2.5 rounded-xl border border-[#e4e9f2] bg-[#fafcff] p-3 text-xs font-bold text-[#101d3b] hover:border-[var(--blue)] hover:bg-white transition-all">
                            <i data-lucide="award" class="w-4 h-4 text-[var(--blue)] shrink-0"></i>
                            <span class="truncate">Supporter</span>
                        </a>
                    @endcan
                    <a href="{{ route('admin.help') }}" class="flex items-center gap-2.5 rounded-xl border border-[#e4e9f2] bg-[#fafcff] p-3 text-xs font-bold text-[#101d3b] hover:border-[var(--blue)] hover:bg-white transition-all">
                        <i data-lucide="circle-help" class="w-4 h-4 text-[var(--blue)] shrink-0"></i>
                        <span class="truncate">Panduan SOP</span>
                    </a>
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.admin>
