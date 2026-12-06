<?php

namespace Database\Seeders;

use App\Enums\MatchPhase;
use App\Enums\MatchStage;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\NewsPost;
use App\Models\SupporterBoard;
use App\Models\SupporterScore;
use App\Models\Team;
use App\Models\TeamOfficial;
use App\Models\TeamPlayer;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Seeder;

class StmCup2026TournamentSeeder extends Seeder
{
    /**
     * Exact 36-slot knockout seeding mapped from KNOCK OUT.pdf & UNDANGAN TM 36 BESAR STM CUP 2026.pdf.
     *
     * @var array<int, array{name: string, pool: int}>
     */
    public const SLOT_TEAMS = [
        1 => ['name' => 'SMPN 2 GARUT F', 'pool' => 19],
        2 => ['name' => 'SMPN 1 SELAAWI', 'pool' => 15],
        3 => ['name' => 'SMPN 1 SUKAWENING', 'pool' => 12],
        4 => ['name' => 'SMPN 1 KERSAMANAH', 'pool' => 2],
        5 => ['name' => 'SMPN 1 CIGEDUG', 'pool' => 11],
        6 => ['name' => 'SMPN 3 TAROGONG KIDUL', 'pool' => 4],
        7 => ['name' => 'SMPN 2 GARUT C', 'pool' => 32],
        8 => ['name' => 'SMPN 5 TARKID B', 'pool' => 7],
        9 => ['name' => 'SMPN 2 BAYONGBONG A', 'pool' => 26],
        10 => ['name' => 'SMPN 2 TARKID A', 'pool' => 22],
        11 => ['name' => 'SMPN 4 MALANGBONG', 'pool' => 10],
        12 => ['name' => 'MTS HIDAYATUL FAIZIEN', 'pool' => 3],
        13 => ['name' => 'SMPN 3 BANYURESMI', 'pool' => 24],
        14 => ['name' => 'SMPN 2 KARANGPAWITAN A', 'pool' => 36],
        15 => ['name' => 'MTSN 1 GARUT B', 'pool' => 1],
        16 => ['name' => 'SMPN 4 BAYONGBONG B', 'pool' => 29],
        17 => ['name' => 'SMPN 5 TARKID A', 'pool' => 6],
        18 => ['name' => 'SMPN 1 WANARAJA B', 'pool' => 16],
        19 => ['name' => 'SMPN 1 BANYURESMI', 'pool' => 9],
        20 => ['name' => 'SMPN 2 KARANGPAWITAN B', 'pool' => 34],
        21 => ['name' => 'SMPN 1 CIKAJANG A', 'pool' => 30],
        22 => ['name' => 'SMP MUSLIMIN BANYURESMI', 'pool' => 28],
        23 => ['name' => 'MTS AL ROHMAH A', 'pool' => 31],
        24 => ['name' => 'MTS AL IRSYAD', 'pool' => 14],
        25 => ['name' => 'SMPN 2 GARUT B', 'pool' => 21],
        26 => ['name' => 'SMPN 2 GARUT D', 'pool' => 5],
        27 => ['name' => 'SMPN 2 CISURUPAN', 'pool' => 25],
        28 => ['name' => 'SMPN 1 BAYONGBONG A', 'pool' => 8],
        29 => ['name' => 'SMPN 1 PAMEUNGPEUK', 'pool' => 35],
        30 => ['name' => 'SMPN 1 SAMARANG A', 'pool' => 27],
        31 => ['name' => 'SMP IT AL KHOIRIYYAH', 'pool' => 13],
        32 => ['name' => 'SMPN 4 GARUT A', 'pool' => 18],
        33 => ['name' => 'SMPN 1 GARUT C', 'pool' => 33],
        34 => ['name' => 'SMPN 1 KADUNGORA A', 'pool' => 20],
        35 => ['name' => 'SMPN 1 CILAWU A', 'pool' => 17],
        36 => ['name' => 'SMPN 1 TARKAL C', 'pool' => 23],
    ];

    /**
     * Exact bracket structure for matches #109 - #144 matching BAGAN FASE KNOCKOUT.pdf.
     *
     * @return array<int, array{0: array{0: string, 1: int}, 1: array{0: string, 1: int}}>
     */
    public static function bracketDefinition(): array
    {
        $defs = [
            109 => [['slot', 1], ['slot', 2]],
            110 => [['slot', 3], ['slot', 4]],
            111 => [['slot', 5], ['slot', 6]],
            112 => [['slot', 7], ['slot', 8]],
            113 => [['winner', 109], ['slot', 9]],
            120 => [['slot', 22], ['winner', 110]],
            121 => [['winner', 111], ['slot', 23]],
            128 => [['slot', 36], ['winner', 112]],
        ];

        for ($i = 114; $i <= 119; $i++) {
            $defs[$i] = [['slot', 10 + ($i - 114) * 2], ['slot', 11 + ($i - 114) * 2]];
        }

        for ($i = 122; $i <= 127; $i++) {
            $defs[$i] = [['slot', 24 + ($i - 122) * 2], ['slot', 25 + ($i - 122) * 2]];
        }

        for ($i = 129; $i <= 136; $i++) {
            $defs[$i] = [['winner', 113 + ($i - 129) * 2], ['winner', 114 + ($i - 129) * 2]];
        }

        for ($i = 137; $i <= 140; $i++) {
            $defs[$i] = [['winner', 129 + ($i - 137) * 2], ['winner', 130 + ($i - 137) * 2]];
        }

        $defs[141] = [['winner', 137], ['winner', 138]];
        $defs[142] = [['winner', 139], ['winner', 140]];
        $defs[143] = [['loser', 141], ['loser', 142]];
        $defs[144] = [['winner', 141], ['winner', 142]];

        ksort($defs);

        return $defs;
    }

    public function run(): void
    {
        $tournament = Tournament::updateOrCreate(
            ['slug' => 'stm-cup-2026'],
            [
                'name' => 'STM CUP 2026',
                'subtitle' => 'Kejuaraan Futsal Antar SMP/MTs Sederajat · SMK Negeri 2 Garut',
                'theme_font' => 'DM Sans',
                'primary_color' => '#315de8',
                'half_duration' => 20,
                'break_duration' => 10,
                'extra_duration' => 5,
                'penalty_kickers' => 5,
                'extra_kickers' => 1,
                'yellow_card_limit' => 2,
                'red_card_suspension' => 1,
                'payment_account_info' => 'Hubungi panitia STM CUP 2026 · Gedung Putih SMKN 2 Garut (smkn2garutcup@gmail.com)',
                'show_photos' => true,
                'show_timer' => true,
                'accounts_note' => 'Panitia Pelaksana STM CUP 2026 · SMK Negeri 2 Garut',
                'is_active' => true,
            ]
        );

        $teamsBySlot = [];

        foreach (self::SLOT_TEAMS as $slot => $info) {
            $team = Team::updateOrCreate(
                ['tournament_id' => $tournament->id, 'slot_number' => $slot],
                ['name' => $info['name'], 'pool_number' => $info['pool']]
            );

            $teamsBySlot[$slot] = $team;

            // Ensure 12 player slots (5 starters + 7 reserves) exist per team
            for ($p = 1; $p <= 12; $p++) {
                TeamPlayer::firstOrCreate(
                    ['team_id' => $team->id, 'order_no' => $p],
                    [
                        'full_name' => 'Pemain '.$p.' '.$team->name,
                        'jersey_number' => (string) $p,
                        'is_starter' => $p <= 5,
                    ]
                );
            }

            // Ensure 3 official slots exist per team
            $officialRoles = [1 => 'manager', 2 => 'head_coach', 3 => 'official'];
            foreach ($officialRoles as $order => $role) {
                TeamOfficial::firstOrCreate(
                    ['team_id' => $team->id, 'order_no' => $order],
                    [
                        'role' => $role,
                        'full_name' => '',
                    ]
                );
            }
        }

        // Seed 36 knockout matches (#109 - #144)
        $matchesByNumber = [];
        foreach (self::bracketDefinition() as $matchNumber => [$homeSource, $awaySource]) {
            $homeTeamId = $homeSource[0] === 'slot' ? ($teamsBySlot[$homeSource[1]]->id ?? null) : null;
            $awayTeamId = $awaySource[0] === 'slot' ? ($teamsBySlot[$awaySource[1]]->id ?? null) : null;

            $matchesByNumber[$matchNumber] = GameMatch::firstOrCreate(
                ['tournament_id' => $tournament->id, 'match_number' => $matchNumber],
                [
                    'phase' => MatchPhase::fromMatchNumber($matchNumber),
                    'home_source_type' => $homeSource[0],
                    'home_source_ref' => $homeSource[1],
                    'away_source_type' => $awaySource[0],
                    'away_source_ref' => $awaySource[1],
                    'home_team_id' => $homeTeamId,
                    'away_team_id' => $awayTeamId,
                    'status' => MatchStatus::UNSCHEDULED,
                    'stage' => MatchStage::NOT_STARTED,
                    'timezone' => 'Asia/Jakarta',
                    'public_schedule' => true,
                    'public_result' => false,
                ]
            );
        }

        // Assign preliminary matches (#109-#112) to default live operator account
        $operator = User::where('email', 'operator@bosfest.local')->first();
        if ($operator && $operator->assignedMatches()->count() === 0) {
            $operator->assignedMatches()->sync([
                $matchesByNumber[109]->id,
                $matchesByNumber[110]->id,
                $matchesByNumber[111]->id,
                $matchesByNumber[112]->id,
            ]);
        }

        // Initialize Best Supporter board with 36 participating schools ready to score
        $board = SupporterBoard::firstOrCreate(
            ['tournament_id' => $tournament->id],
            ['is_published' => false]
        );

        if ($board->scores()->count() === 0) {
            $order = 1;
            foreach (self::SLOT_TEAMS as $info) {
                SupporterScore::create([
                    'supporter_board_id' => $board->id,
                    'sort_order' => $order++,
                    'school_name' => $info['name'],
                    'total_score' => 0,
                ]);
            }
        }

        // Seed official welcome announcement
        if ($tournament->newsPosts()->count() === 0) {
            $admin = User::where('email', 'superadmin@bosfest.local')->first();
            NewsPost::create([
                'tournament_id' => $tournament->id,
                'title' => 'Fase Knockout 36 Besar STM CUP 2026 Resmi Dimulai',
                'body' => 'Sebanyak 36 tim SMP/MTs sederajat telah lolos ke babak knockout STM CUP 2026 SMK Negeri 2 Garut. Pantau jadwal resmi, bagan pertandingan #109–#144, skor langsung, serta informasi pemesanan tiket fisik melalui portal resmi BOSFEST Sport Management.',
                'is_public' => true,
                'author_id' => $admin?->id,
            ]);
        }
    }
}
