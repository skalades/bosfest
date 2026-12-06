<?php

namespace Tests\Feature;

use App\Enums\MatchEventType;
use App\Enums\MatchStage;
use App\Enums\MatchStatus;
use App\Livewire\Admin\LiveMatchConsole;
use App\Livewire\Admin\ScheduleManager;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Models\User;
use App\Services\LiveMatchService;
use App\Services\SuspensionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MatchResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_reset_match_restores_initial_state_clears_events_and_reverts_downstream_bracket(): void
    {
        $live = app(LiveMatchService::class);
        $suspension = app(SuspensionService::class);
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $tournament = Tournament::current();

        $m109 = GameMatch::where('match_number', 109)->with('homeTeam.players')->firstOrFail();
        $homeTeamId = $m109->home_team_id;
        $awayTeamId = $m109->away_team_id;
        $player = $m109->homeTeam->players->first();

        // Schedule & DSP note should survive match reset
        $m109->update([
            'scheduled_date' => '2026-12-10',
            'start_time' => '08:00',
            'end_time' => '08:50',
            'venue' => 'Lapangan Utama',
            'status' => MatchStatus::SCHEDULED,
            'dsp_note' => 'Lineup resmi inti',
        ]);

        // Play, record events (goal + red card), finish, and approve
        $live->start($m109->fresh(), $superAdmin);
        $live->recordEvent($m109->fresh(), 'home', MatchEventType::GOAL, $player->id, null, null, $superAdmin);
        $live->recordEvent($m109->fresh(), 'home', MatchEventType::RED_CARD, $player->id, null, null, $superAdmin);
        $live->finish($m109->fresh(), $superAdmin);
        $live->approve($m109->fresh(), $superAdmin);

        $m113 = GameMatch::where('match_number', 113)->firstOrFail();
        $this->assertSame($homeTeamId, $m113->home_team_id);
        $this->assertTrue($suspension->evaluatePlayer($player, $tournament)['is_suspended']);
        $this->assertTrue($m109->fresh()->hasResettableState());

        // Reset Match #109
        $reset = $live->reset($m109->fresh(), $superAdmin);

        $this->assertSame(0, (int) $reset->home_score);
        $this->assertSame(0, (int) $reset->away_score);
        $this->assertSame(0, (int) $reset->pen_home);
        $this->assertSame(0, (int) $reset->pen_away);
        $this->assertSame(0, (int) $reset->elapsed_seconds);
        $this->assertNull($reset->started_at);
        $this->assertNull($reset->timer_resumed_at);
        $this->assertNull($reset->dsp_locked_at);
        $this->assertSame(MatchStatus::SCHEDULED, $reset->status);
        $this->assertSame(MatchStage::NOT_STARTED, $reset->stage);
        $this->assertFalse($reset->is_approved);
        $this->assertNull($reset->approved_by);
        $this->assertNull($reset->approved_at);
        $this->assertNull($reset->winner_team_id);
        $this->assertNull($reset->winner_decision);
        $this->assertNull($reset->winner_source);
        $this->assertNull($reset->winner_updated_at);
        $this->assertFalse($reset->public_result);

        // Teams, schedule, and DSP note must remain intact
        $this->assertSame($homeTeamId, $reset->home_team_id);
        $this->assertSame($awayTeamId, $reset->away_team_id);
        $this->assertSame('2026-12-10', $reset->scheduled_date?->format('Y-m-d'));
        $this->assertSame('08:00', $reset->start_time);
        $this->assertSame('Lapangan Utama', $reset->venue);
        $this->assertSame('Lineup resmi inti', $reset->dsp_note);

        // Match events cleared, suspension cleared, downstream bracket slot reverted
        $this->assertSame(0, $reset->events()->count());
        $this->assertFalse($suspension->evaluatePlayer($player, $tournament)['is_suspended']);
        $this->assertNull($m113->fresh()->home_team_id);
        $this->assertFalse($reset->hasResettableState());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'Mereset pertandingan Match #109',
        ]);
    }

    public function test_reset_unscheduled_match_returns_to_unscheduled_status(): void
    {
        $live = app(LiveMatchService::class);
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $m109 = GameMatch::where('match_number', 109)->firstOrFail();

        $m109->update([
            'scheduled_date' => null,
            'start_time' => null,
            'end_time' => null,
            'status' => MatchStatus::UNSCHEDULED,
        ]);

        $live->start($m109->fresh(), $superAdmin);
        $live->recordEvent($m109->fresh(), 'away', MatchEventType::GOAL, null, null, null, $superAdmin);

        $reset = $live->reset($m109->fresh(), $superAdmin);

        $this->assertSame(MatchStatus::UNSCHEDULED, $reset->status);
        $this->assertSame(0, (int) $reset->away_score);
        $this->assertSame(0, $reset->events()->count());
    }

    public function test_reset_is_blocked_when_match_or_downstream_match_is_locked(): void
    {
        $live = app(LiveMatchService::class);
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();

        $m109 = GameMatch::where('match_number', 109)->firstOrFail();
        $live->start($m109, $superAdmin);
        $live->recordEvent($m109->fresh(), 'home', MatchEventType::GOAL, null, null, null, $superAdmin);
        $live->finish($m109->fresh(), $superAdmin);
        $live->approve($m109->fresh(), $superAdmin);
        $live->toggleLock($m109->fresh(), $superAdmin);

        // Self-locked match cannot be reset
        try {
            $live->reset($m109->fresh(), $superAdmin);
            $this->fail('Expected ValidationException when resetting a locked match.');
        } catch (ValidationException) {
            $this->assertSame(1, (int) $m109->fresh()->home_score);
            $this->assertSame(1, $m109->events()->count());
        }

        // Unlock #109, play & lock downstream #113 -> resetting #109 must roll back atomically
        $live->toggleLock($m109->fresh(), $superAdmin);
        $m113 = GameMatch::where('match_number', 113)->firstOrFail();
        $live->start($m113, $superAdmin);
        $live->recordEvent($m113->fresh(), 'home', MatchEventType::GOAL, null, null, null, $superAdmin);
        $live->finish($m113->fresh(), $superAdmin);
        $live->approve($m113->fresh(), $superAdmin);
        $live->toggleLock($m113->fresh(), $superAdmin);

        try {
            $live->reset($m109->fresh(), $superAdmin);
            $this->fail('Expected ValidationException when downstream match is locked.');
        } catch (ValidationException) {
            $this->assertTrue($m109->fresh()->is_approved);
            $this->assertSame(1, (int) $m109->fresh()->home_score);
            $this->assertSame(1, $m109->events()->count());
        }
    }

    public function test_live_console_and_schedule_manager_support_reset_with_rbac_enforcement(): void
    {
        $live = app(LiveMatchService::class);
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $operator = User::where('email', 'operator@bosfest.local')->firstOrFail();
        $m109 = GameMatch::where('match_number', 109)->firstOrFail();
        $m110 = GameMatch::where('match_number', 110)->firstOrFail();
        $unassignedMatch = GameMatch::where('match_number', 114)->firstOrFail();

        // Start #109 and reset from LiveMatchConsole as Super Admin
        $live->start($m109, $superAdmin);
        $live->recordEvent($m109->fresh(), 'home', MatchEventType::GOAL, null, null, null, $superAdmin);

        Livewire::actingAs($superAdmin)
            ->test(LiveMatchConsole::class, ['matchNumber' => 109])
            ->call('runAction', 'reset')
            ->assertDispatched('match-updated');

        $this->assertNull($m109->fresh()->started_at);
        $this->assertSame(0, (int) $m109->fresh()->home_score);

        // Start #110 and reset from ScheduleManager as Super Admin
        $live->start($m110, $superAdmin);
        $live->recordEvent($m110->fresh(), 'away', MatchEventType::GOAL, null, null, null, $superAdmin);

        Livewire::actingAs($superAdmin)
            ->test(ScheduleManager::class)
            ->call('resetMatch', $m110->id)
            ->assertDispatched('match-updated');

        $this->assertNull($m110->fresh()->started_at);
        $this->assertSame(0, (int) $m110->fresh()->away_score);

        // Operator cannot reset an unassigned match via ScheduleManager or LiveMatchConsole
        $live->start($unassignedMatch, $superAdmin);
        $live->recordEvent($unassignedMatch->fresh(), 'home', MatchEventType::GOAL, null, null, null, $superAdmin);

        Livewire::actingAs($operator)
            ->test(ScheduleManager::class)
            ->call('resetMatch', $unassignedMatch->id);

        $this->assertNotNull($unassignedMatch->fresh()->started_at);
        $this->assertSame(1, (int) $unassignedMatch->fresh()->home_score);

        Livewire::actingAs($operator)
            ->test(LiveMatchConsole::class)
            ->set('selectedMatchId', $unassignedMatch->id)
            ->call('runAction', 'reset');

        $this->assertNotNull($unassignedMatch->fresh()->started_at);
    }

    public function test_http_reset_endpoint_enforces_rbac_and_views_render_reset_buttons(): void
    {
        $live = app(LiveMatchService::class);
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $operator = User::where('email', 'operator@bosfest.local')->firstOrFail();
        $m109 = GameMatch::where('match_number', 109)->firstOrFail();
        $unassignedMatch = GameMatch::where('match_number', 114)->firstOrFail();

        $live->start($m109, $superAdmin);
        $live->recordEvent($m109->fresh(), 'home', MatchEventType::GOAL, null, null, null, $superAdmin);

        // Guest redirected to login
        $this->post(route('admin.matches.reset', $m109))->assertRedirect('/login');

        // Operator blocked (403) on unassigned match
        $this->actingAs($operator)
            ->post(route('admin.matches.reset', $unassignedMatch))
            ->assertForbidden();

        // Admin views render reset controls cleanly
        $this->actingAs($superAdmin)->get('/admin')->assertOk()->assertSee('Reset');
        $this->actingAs($superAdmin)->get('/admin/live')->assertOk()->assertSee('Reset Pertandingan');
        $this->actingAs($superAdmin)->get('/admin/jadwal')->assertOk()->assertSee('Reset Pertandingan');
        $this->actingAs($superAdmin)->get('/admin/bracket')->assertOk()->assertSee('reset_url');

        // Public bracket never exposes admin reset_url
        $this->get('/bracket')->assertOk()->assertDontSee('/admin/pertandingan/');

        // Super Admin resets Match #109 via HTTP endpoint
        $this->actingAs($superAdmin)
            ->post(route('admin.matches.reset', $m109))
            ->assertRedirect()
            ->assertSessionHas('toast');

        $this->assertNull($m109->fresh()->started_at);
        $this->assertSame(0, (int) $m109->fresh()->home_score);
        $this->assertSame(0, $m109->events()->count());
    }
}
