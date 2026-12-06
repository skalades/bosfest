<?php

namespace Tests\Feature;

use App\Models\GameMatch;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BosfestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_portal_pages_load_cleanly_and_ticket_booking_works(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('STM CUP 2026')
            ->assertSee('Perjalanan Knockout 36 Besar')
            ->assertSee('Semua Aksi Turnamen dalam Satu Tempat')
            ->assertSee('Jadwal Pertandingan Terdekat')
            ->assertSee('SMPN 2 GARUT F');
        $this->get('/jadwal')->assertOk();
        $this->get('/bracket')->assertOk()->assertSee('FASE KNOCKOUT');
        $this->get('/best-supporter')->assertOk()->assertSee('belum dipublikasikan');
        $this->get('/tiket')->assertOk();
        $this->get('/berita')->assertOk();
        $this->get('/login')->assertOk()->assertSee('Masuk ke Akun Anda')->assertSee('Panel Operasional Pertandingan');

        $match = GameMatch::where('match_number', 109)->firstOrFail();

        $response = $this->post('/tiket', [
            'buyer_name' => 'Budi Santoso',
            'buyer_contact' => '081234567890',
            'match_id' => $match->id,
            'quantity' => 3,
            'payment_method' => 'Transfer rekening panitia',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('ticket_bookings', [
            'buyer_name' => 'Budi Santoso',
            'match_id' => $match->id,
            'quantity' => 3,
        ]);
    }

    public function test_rbac_isolates_operator_from_admin_and_super_admin_routes(): void
    {
        $operator = User::where('email', 'operator@bosfest.local')->firstOrFail();
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();

        // Guest redirected to login
        $this->get('/admin')->assertRedirect('/login');

        // Operator can access dashboard, live, schedule, help
        $this->actingAs($operator)->get('/admin')->assertOk();
        $this->actingAs($operator)->get('/admin/live')->assertOk();
        $this->actingAs($operator)->get('/admin/jadwal')->assertOk();
        $this->actingAs($operator)->get('/admin/bantuan')->assertOk();

        // Operator is blocked (403) from settings, accounts, audit, teams, supporter
        $this->actingAs($operator)->get('/admin/pengaturan')->assertForbidden();
        $this->actingAs($operator)->get('/admin/akun')->assertForbidden();
        $this->actingAs($operator)->get('/admin/audit')->assertForbidden();
        $this->actingAs($operator)->get('/admin/tim')->assertForbidden();
        $this->actingAs($operator)->get('/admin/supporter')->assertForbidden();

        // Super Admin can access all operational modules
        foreach (['/admin', '/admin/live', '/admin/jadwal', '/admin/bracket', '/admin/tim', '/admin/pemain', '/admin/supporter', '/admin/tiket', '/admin/konten', '/admin/statistik', '/admin/akun', '/admin/pengaturan', '/admin/audit', '/admin/laporan', '/admin/bantuan'] as $uri) {
            $this->actingAs($superAdmin)->get($uri)->assertOk();
        }
    }

    public function test_admin_can_download_a4_pdf_report_and_json_backup(): void
    {
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $match = Tournament::current()->matches()->where('match_number', 109)->firstOrFail();

        $pdfResponse = $this->actingAs($superAdmin)->get(route('admin.report.pdf', $match));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));

        $backupResponse = $this->actingAs($superAdmin)->get(route('admin.audit.backup'));
        $backupResponse->assertOk();
        $this->assertStringContainsString('application/json', (string) $backupResponse->headers->get('content-type'));
        $this->assertStringContainsString('STM CUP 2026', $backupResponse->getContent());
    }
}
