<?php

namespace Tests\Unit;

use App\Enums\MatchEventType;
use App\Models\Tournament;
use App\Models\User;
use App\Services\BracketService;
use App\Services\LiveMatchService;
use App\Services\ScheduleService;
use App\Services\SuspensionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BracketAndSuspensionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_stm_cup_2026_seeder_populates_36_teams_and_36_matches(): void
    {
        $tournament = Tournament::current();
        $this->assertNotNull($tournament);
        $this->assertSame(36, $tournament->teams()->count());
        $this->assertSame(36, $tournament->matches()->count());

        $m109 = $tournament->matches()->where('match_number', 109)->with(['homeTeam', 'awayTeam'])->firstOrFail();
        $this->assertSame('SMPN 2 GARUT F', $m109->homeTeam->name);
        $this->assertSame('SMPN 1 SELAAWI', $m109->awayTeam->name);

        $m113 = $tournament->matches()->where('match_number', 113)->with(['homeTeam', 'awayTeam'])->firstOrFail();
        $this->assertNull($m113->home_team_id);
        $this->assertSame('SMPN 2 BAYONGBONG A', $m113->awayTeam->name);
    }

    public function test_approving_match_propagates_winner_and_semifinal_loser_to_third_place(): void
    {
        $live = app(LiveMatchService::class);
        $admin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $tournament = Tournament::current();

        // Approve Match #109 -> Away (SMPN 1 SELAAWI) wins 1-3 -> advances to Match #113 home slot
        $m109 = $tournament->matches()->where('match_number', 109)->firstOrFail();
        $live->start($m109, $admin);
        $m109->update(['home_score' => 1, 'away_score' => 3]);
        $live->finish($m109, $admin);
        $live->approve($m109->fresh(), $admin);

        $m113 = $tournament->matches()->where('match_number', 113)->with('homeTeam')->firstOrFail();
        $this->assertSame('SMPN 1 SELAAWI', $m113->homeTeam?->name);

        // Verify semifinal (#141) feeds winner to Final (#144) and loser to 3rd Place (#143)
        $teamA = $tournament->teams()->where('slot_number', 1)->firstOrFail();
        $teamB = $tournament->teams()->where('slot_number', 2)->firstOrFail();
        $m141 = $tournament->matches()->where('match_number', 141)->firstOrFail();
        $m141->update(['home_team_id' => $teamA->id, 'away_team_id' => $teamB->id]);

        $live->start($m141, $admin);
        $m141->update(['home_score' => 4, 'away_score' => 2]);
        $live->finish($m141, $admin);
        $live->approve($m141->fresh(), $admin);

        $m144 = $tournament->matches()->where('match_number', 144)->firstOrFail();
        $m143 = $tournament->matches()->where('match_number', 143)->firstOrFail();
        $this->assertSame($teamA->id, $m144->home_team_id);
        $this->assertSame($teamB->id, $m143->home_team_id);

        $board = app(BracketService::class)->buildBoardData($tournament, false);
        $this->assertCount(36, $board['cards']);
    }

    public function test_schedule_service_blocks_venue_time_conflicts_and_supports_bulk(): void
    {
        $schedule = app(ScheduleService::class);
        $admin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $tournament = Tournament::current();

        $count = $schedule->applyBulk($tournament, [
            'from' => 109,
            'to' => 112,
            'date' => '2026-12-10',
            'start_time' => '08:00',
            'duration' => 50,
            'interval' => 10,
            'break_after' => 2,
            'break_duration' => 20,
            'venue' => 'Lapangan Utama',
            'timezone' => 'Asia/Jakarta',
        ], $admin);

        $this->assertSame(4, $count);
        $m111 = $tournament->matches()->where('match_number', 111)->firstOrFail();
        $this->assertSame('10:20', $m111->start_time);

        // Attempting to schedule Match #113 at the exact overlapping time on the same venue must fail
        $m113 = $tournament->matches()->where('match_number', 113)->firstOrFail();
        $this->expectException(ValidationException::class);

        $schedule->saveSingle($m113, [
            'scheduled_date' => '2026-12-10',
            'start_time' => '08:30',
            'end_time' => '09:20',
            'venue' => 'Lapangan Utama',
            'timezone' => 'Asia/Jakarta',
            'status' => 'scheduled',
        ], $admin);
    }

    public function test_cross_match_yellow_card_accumulation_flags_suspension(): void
    {
        $live = app(LiveMatchService::class);
        $suspension = app(SuspensionService::class);
        $admin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $tournament = Tournament::current();

        $m109 = $tournament->matches()->where('match_number', 109)->with('homeTeam.players')->firstOrFail();
        $player = $m109->homeTeam->players->first();

        $live->start($m109, $admin);
        $live->recordEvent($m109, 'home', MatchEventType::YELLOW_CARD, $player->id, null, null, $admin);

        $eval1 = $suspension->evaluatePlayer($player, $tournament);
        $this->assertSame(1, $eval1['yellow_cards']);
        $this->assertFalse($eval1['is_suspended']);

        $ev2 = $live->recordEvent($m109, 'home', MatchEventType::YELLOW_CARD, $player->id, null, null, $admin);
        $eval2 = $suspension->evaluatePlayer($player, $tournament);
        $this->assertSame(2, $eval2['yellow_cards']);
        $this->assertTrue($eval2['is_suspended']);
        $this->assertNotNull($ev2->extra_note);
    }
}
