<?php

namespace App\Support;

use App\Enums\MatchStatus;
use App\Enums\TicketStatus;
use App\Models\Tournament;
use App\Models\User;

class AdminNavigation
{
    /**
     * Compute lightweight operational badge counters for navigation chrome.
     *
     * @return array{live_count: int, pending_tickets_count: int}
     */
    public static function badges(?Tournament $tournament, ?User $user): array
    {
        if (! $tournament || ! $user) {
            return [
                'live_count' => 0,
                'pending_tickets_count' => 0,
            ];
        }

        $liveCount = $tournament->matches()
            ->where('status', MatchStatus::LIVE->value)
            ->count();

        $pendingTicketsCount = $user->can('manage_tickets')
            ? $tournament->ticketBookings()
                ->whereIn('status', [
                    TicketStatus::AWAITING_PAYMENT->value,
                    TicketStatus::AWAITING_VERIFICATION->value,
                ])
                ->count()
            : 0;

        return [
            'live_count' => $liveCount,
            'pending_tickets_count' => $pendingTicketsCount,
        ];
    }

    /**
     * Structured navigation groups filtered by the authenticated user's RBAC.
     *
     * @param  array{live_count?: int, pending_tickets_count?: int}  $badges
     * @return list<array{key: string, label: string, items: list<array<string, mixed>>}>
     */
    public static function groups(User $user, array $badges = []): array
    {
        $isStaffLead = $user->hasAnyRole(['super_admin', 'admin', 'match_commissioner']);
        $liveCount = (int) ($badges['live_count'] ?? 0);
        $pendingTickets = (int) ($badges['pending_tickets_count'] ?? 0);

        $matchItems = [
            [
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'short_label' => 'Beranda',
                'route' => 'admin.dashboard',
                'icon' => 'layout-dashboard',
                'keywords' => 'beranda home overview ringkasan dashboard',
            ],
            [
                'key' => 'live',
                'label' => 'Live Match',
                'short_label' => 'Live',
                'route' => 'admin.live',
                'icon' => 'radio',
                'is_live' => true,
                'badge' => $liveCount > 0 ? $liveCount : null,
                'badge_variant' => 'danger',
                'keywords' => 'live match skor timer wasit gol kartu pertandingan langsung',
            ],
            [
                'key' => 'schedule',
                'label' => 'Jadwal & Pertandingan',
                'short_label' => 'Jadwal',
                'route' => 'admin.schedule',
                'icon' => 'calendar-days',
                'keywords' => 'jadwal schedule pertandingan venue waktu bulk kalender',
            ],
        ];

        if ($isStaffLead) {
            $matchItems[] = [
                'key' => 'bracket',
                'label' => 'Bracket 36 Besar',
                'short_label' => 'Bracket',
                'route' => 'admin.bracket',
                'icon' => 'git-branch',
                'keywords' => 'bracket bagan knockout 36 besar final',
            ];
        }

        $dataItems = [];

        if ($user->can('edit_teams')) {
            $dataItems[] = [
                'key' => 'teams',
                'label' => 'Tim & Peserta',
                'short_label' => 'Tim',
                'route' => 'admin.teams',
                'icon' => 'users',
                'keywords' => 'tim sekolah peserta slot pool 36',
            ];
        }

        if ($isStaffLead) {
            $dataItems[] = [
                'key' => 'players',
                'label' => 'Pemain & DSP',
                'short_label' => 'Pemain',
                'route' => 'admin.players',
                'icon' => 'contact-round',
                'keywords' => 'pemain roster dsp official daftar susunan',
            ];
            $dataItems[] = [
                'key' => 'report',
                'label' => 'Laporan A4 & PDF',
                'short_label' => 'Laporan',
                'route' => 'admin.report',
                'icon' => 'file-text',
                'keywords' => 'laporan report pdf cetak print a4 dokumen',
            ];
        }

        if ($user->can('manage_supporter')) {
            $dataItems[] = [
                'key' => 'supporter',
                'label' => 'Best Supporter',
                'short_label' => 'Supporter',
                'route' => 'admin.supporter',
                'icon' => 'award',
                'keywords' => 'supporter nilai poin ranking juri tribun',
            ];
        }

        if ($user->can('manage_tickets')) {
            $dataItems[] = [
                'key' => 'tickets',
                'label' => 'Booking Tiket',
                'short_label' => 'Tiket',
                'route' => 'admin.tickets',
                'icon' => 'ticket',
                'badge' => $pendingTickets > 0 ? $pendingTickets : null,
                'badge_variant' => 'warning',
                'keywords' => 'tiket booking verifikasi pembayaran loket penonton',
            ];
        }

        if ($user->can('manage_content')) {
            $dataItems[] = [
                'key' => 'content',
                'label' => 'Berita & Galeri',
                'short_label' => 'Konten',
                'route' => 'admin.content',
                'icon' => 'newspaper',
                'keywords' => 'berita pengumuman galeri foto konten publikasi',
            ];
        }

        if ($user->can('view_statistics')) {
            $dataItems[] = [
                'key' => 'statistics',
                'label' => 'Statistik',
                'short_label' => 'Statistik',
                'route' => 'admin.statistics',
                'icon' => 'chart-no-axes-column',
                'keywords' => 'statistik analitik gol progres babak',
            ];
        }

        $adminItems = [];

        if ($user->can('manage_accounts')) {
            $adminItems[] = [
                'key' => 'accounts',
                'label' => 'Akun & Hak Akses',
                'short_label' => 'Akun',
                'route' => 'admin.accounts',
                'icon' => 'shield-check',
                'keywords' => 'akun user panitia rbac role operator penugasan',
            ];
        }

        if ($user->can('manage_settings')) {
            $adminItems[] = [
                'key' => 'settings',
                'label' => 'Pengaturan Kompetisi',
                'short_label' => 'Pengaturan',
                'route' => 'admin.settings',
                'icon' => 'sliders-horizontal',
                'keywords' => 'pengaturan settings tema warna logo durasi penalti rekening',
            ];
        }

        if ($user->can('view_audit')) {
            $adminItems[] = [
                'key' => 'audit',
                'label' => 'Audit Log & Backup',
                'short_label' => 'Audit',
                'route' => 'admin.audit',
                'icon' => 'history',
                'keywords' => 'audit log riwayat backup snapshot json keamanan',
            ];
        }

        $adminItems[] = [
            'key' => 'help',
            'label' => 'Panduan Operasional',
            'short_label' => 'Panduan',
            'route' => 'admin.help',
            'icon' => 'circle-help',
            'keywords' => 'panduan sop bantuan alur kerja',
        ];

        $groups = [
            [
                'key' => 'matches',
                'label' => 'Pertandingan',
                'items' => $matchItems,
            ],
        ];

        if ($dataItems !== []) {
            $groups[] = [
                'key' => 'data',
                'label' => 'Data & Layanan',
                'items' => $dataItems,
            ];
        }

        $groups[] = [
            'key' => 'system',
            'label' => 'Administrasi',
            'items' => $adminItems,
        ];

        return $groups;
    }

    /**
     * Flat list of all permitted navigation items (ideal for mobile quick search).
     *
     * @param  array{live_count?: int, pending_tickets_count?: int}  $badges
     * @return list<array<string, mixed>>
     */
    public static function flatItems(User $user, array $badges = []): array
    {
        $items = [];
        foreach (self::groups($user, $badges) as $group) {
            foreach ($group['items'] as $item) {
                $item['group_label'] = $group['label'];
                $item['url'] = route($item['route']);
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * Primary 4 bottom tab-bar items tailored to the user's role.
     * Slot 5 is always the "Menu" launcher button.
     *
     * @param  array{live_count?: int, pending_tickets_count?: int}  $badges
     * @return list<array<string, mixed>>
     */
    public static function bottomNavItems(User $user, array $badges = []): array
    {
        $byKey = [];
        foreach (self::flatItems($user, $badges) as $item) {
            $byKey[$item['key']] = $item;
        }

        $preferredFourth = match (true) {
            isset($byKey['tickets']) => 'tickets',
            isset($byKey['bracket']) => 'bracket',
            isset($byKey['teams']) => 'teams',
            default => 'help',
        };

        $keys = array_values(array_filter(
            ['dashboard', 'live', 'schedule', $preferredFourth],
            fn (string $k) => isset($byKey[$k])
        ));

        return array_map(fn (string $k) => $byKey[$k], $keys);
    }
}
