<?php

namespace Tests\Feature;

use App\Enums\MatchEventType;
use App\Livewire\Admin\HeaderModals;
use App\Livewire\Admin\LiveMatchConsole;
use App\Models\GameMatch;
use App\Models\TicketBooking;
use App\Models\Tournament;
use App\Models\User;
use App\Services\LiveMatchService;
use App\Services\SuspensionService;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AuditSecurityAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_override_winner_is_blocked_when_match_is_locked(): void
    {
        $live = app(LiveMatchService::class);
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $match = GameMatch::where('match_number', 109)->firstOrFail();

        $live->start($match, $superAdmin);
        $live->recordEvent($match->fresh(), 'home', MatchEventType::GOAL, null, null, null, $superAdmin);
        $live->finish($match->fresh(), $superAdmin);
        $live->approve($match->fresh(), $superAdmin);
        $live->toggleLock($match->fresh(), $superAdmin);

        $this->expectException(ValidationException::class);

        $live->overrideWinner($match->fresh(), [
            'choice' => 'away',
            'actor_name' => 'Super Admin',
            'reason' => 'Trying to bypass lock',
        ], $superAdmin);
    }

    public function test_live_match_state_machine_and_undo_event_maintain_score_integrity(): void
    {
        $live = app(LiveMatchService::class);
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();

        // Cannot start match without both teams assigned
        $m113 = GameMatch::where('match_number', 113)->firstOrFail();
        try {
            $live->start($m113, $superAdmin);
            $this->fail('Expected ValidationException when starting match with missing team.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        // Start Match #109, record a goal, undo it, then record again and finish
        $m109 = GameMatch::where('match_number', 109)->firstOrFail();
        $live->start($m109, $superAdmin);

        $goalEvent = $live->recordEvent($m109->fresh(), 'home', MatchEventType::GOAL, null, null, null, $superAdmin);
        $this->assertSame(1, $m109->fresh()->home_score);

        $live->undoEvent($m109->fresh(), $goalEvent->id, $superAdmin);
        $this->assertSame(0, $m109->fresh()->home_score);
        $this->assertDatabaseMissing('match_events', ['id' => $goalEvent->id]);

        $live->recordEvent($m109->fresh(), 'home', MatchEventType::GOAL, null, null, null, $superAdmin);
        $live->finish($m109->fresh(), $superAdmin);

        // Recording event after match finished must be blocked
        $this->expectException(ValidationException::class);
        $live->recordEvent($m109->fresh(), 'away', MatchEventType::GOAL, null, null, null, $superAdmin);
    }

    public function test_payment_proof_is_stored_privately_and_protected_by_rbac(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $match = GameMatch::where('match_number', 109)->firstOrFail();
        $file = UploadedFile::fake()->image('bukti-transfer.jpg', 400, 400);

        $this->post('/tiket', [
            'buyer_name' => 'Siti Aminah',
            'buyer_contact' => '081299998888',
            'match_id' => $match->id,
            'quantity' => 2,
            'payment_method' => 'Transfer rekening panitia',
            'payment_proof' => $file,
        ])->assertRedirect();

        $booking = TicketBooking::where('buyer_name', 'Siti Aminah')->firstOrFail();
        $this->assertNotNull($booking->payment_proof_path);
        Storage::disk('local')->assertExists($booking->payment_proof_path);
        Storage::disk('public')->assertMissing($booking->payment_proof_path);

        // Guest redirected to login
        $this->get(route('admin.tickets.proof', $booking))->assertRedirect('/login');

        // Operator cannot view ticket proofs
        $operator = User::where('email', 'operator@bosfest.local')->firstOrFail();
        $this->actingAs($operator)->get(route('admin.tickets.proof', $booking))->assertForbidden();

        // Admin can stream the private payment proof
        $admin = User::where('email', 'admin@bosfest.local')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.tickets.proof', $booking))->assertOk();
    }

    public function test_ticket_status_rejects_invalid_enum_and_blocks_booking_approved_match(): void
    {
        $admin = User::where('email', 'admin@bosfest.local')->firstOrFail();
        $live = app(LiveMatchService::class);
        $match = GameMatch::where('match_number', 109)->firstOrFail();

        $booking = TicketBooking::create([
            'tournament_id' => $match->tournament_id,
            'match_id' => $match->id,
            'booking_code' => 'BOS-TEST01-123',
            'buyer_name' => 'Test Buyer',
            'buyer_contact' => '08123456789',
            'quantity' => 1,
            'payment_method' => 'Transfer rekening panitia',
            'status' => 'awaiting_payment',
        ]);

        // Invalid status must return validation error, never 500
        $this->actingAs($admin)
            ->patch(route('admin.tickets.status', $booking), ['status' => 'invalid_status_xyz'])
            ->assertSessionHasErrors('status');

        // Approve Match #109, then public booking must fail validation
        $live->start($match, $admin);
        $live->recordEvent($match->fresh(), 'home', MatchEventType::GOAL, null, null, null, $admin);
        $live->finish($match->fresh(), $admin);
        $live->approve($match->fresh(), $admin);

        $this->post('/tiket', [
            'buyer_name' => 'Late Buyer',
            'buyer_contact' => '081200001111',
            'match_id' => $match->id,
            'quantity' => 1,
            'payment_method' => 'Transfer rekening panitia',
        ])->assertSessionHasErrors('match_id');
    }

    public function test_operator_cannot_tamper_livewire_match_id_to_access_unassigned_match(): void
    {
        $operator = User::where('email', 'operator@bosfest.local')->firstOrFail();
        $unassignedMatch = GameMatch::where('match_number', 114)->firstOrFail();

        Livewire::actingAs($operator)
            ->test(LiveMatchConsole::class)
            ->set('selectedMatchId', $unassignedMatch->id)
            ->call('runAction', 'start');

        $this->assertNull($unassignedMatch->fresh()->started_at);

        Livewire::actingAs($operator)
            ->test(HeaderModals::class)
            ->set('winnerMatchId', $unassignedMatch->id)
            ->set('winnerChoice', 'home')
            ->set('actorName', 'Operator')
            ->set('reason', 'Tamper attempt')
            ->call('saveWinner');

        $this->assertFalse($unassignedMatch->fresh()->is_approved);
    }

    public function test_suspension_clears_after_serving_required_match(): void
    {
        $live = app(LiveMatchService::class);
        $suspension = app(SuspensionService::class);
        $admin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $tournament = Tournament::current();

        $m109 = GameMatch::where('match_number', 109)->with('homeTeam.players')->firstOrFail();
        $player = $m109->homeTeam->players->first();

        // Red card in #109 -> home wins -> advances to #113
        $live->start($m109, $admin);
        $live->recordEvent($m109->fresh(), 'home', MatchEventType::GOAL, $player->id, null, null, $admin);
        $live->recordEvent($m109->fresh(), 'home', MatchEventType::RED_CARD, $player->id, null, null, $admin);
        $live->finish($m109->fresh(), $admin);
        $live->approve($m109->fresh(), $admin);

        // In next match #113, player must be suspended (0 served matches after #109)
        $m113 = GameMatch::where('match_number', 113)->firstOrFail();
        $eval113 = $suspension->evaluatePlayer($player, $tournament, $m113);
        $this->assertTrue($eval113['is_suspended']);

        // Team plays and wins #113 -> advances to #129 -> suspension (1 match) is now served!
        $live->start($m113, $admin);
        $live->recordEvent($m113->fresh(), 'home', MatchEventType::GOAL, null, null, null, $admin);
        $live->finish($m113->fresh(), $admin);
        $live->approve($m113->fresh(), $admin);

        $m129 = GameMatch::where('match_number', 129)->firstOrFail();
        $eval129 = $suspension->evaluatePlayer($player, $tournament, $m129);
        $this->assertFalse($eval129['is_suspended']);
    }

    public function test_admin_seeder_does_not_overwrite_existing_user_password(): void
    {
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $superAdmin->update(['password' => Hash::make('CustomSecret#999')]);

        $this->seed(AdminUserSeeder::class);

        $this->assertTrue(Hash::check('CustomSecret#999', $superAdmin->fresh()->password));
    }

    public function test_settings_whitelists_theme_font_and_clears_cache(): void
    {
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $tournament = Tournament::current();

        $payload = [
            'name' => $tournament->name,
            'subtitle' => $tournament->subtitle,
            'theme_font' => 'DM Sans; } body { display:none',
            'primary_color' => '#315de8',
            'half_duration' => 20,
            'break_duration' => 10,
            'extra_duration' => 5,
            'penalty_kickers' => 5,
            'extra_kickers' => 1,
            'yellow_card_limit' => 2,
            'red_card_suspension' => 1,
            'show_photos' => 1,
            'show_timer' => 1,
        ];

        $this->actingAs($superAdmin)
            ->put(route('admin.settings.update'), $payload)
            ->assertSessionHasErrors('theme_font');

        $payload['theme_font'] = 'Plus Jakarta Sans';
        $this->actingAs($superAdmin)
            ->put(route('admin.settings.update'), $payload)
            ->assertSessionHasNoErrors();

        $this->assertSame('Plus Jakarta Sans', Tournament::current()->theme_font);
    }
}
