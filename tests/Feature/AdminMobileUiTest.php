<?php

namespace Tests\Feature;

use App\Livewire\Admin\SupporterGrid;
use App\Models\User;
use App\Support\AdminNavigation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMobileUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_mobile_management_shell_renders_with_rbac_scoped_navigation(): void
    {
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();
        $operator = User::where('email', 'operator@bosfest.local')->firstOrFail();

        // Super Admin bottom nav has Tiket as 4th tab and all groups in menu sheet
        $superAdminTabs = array_column(AdminNavigation::bottomNavItems($superAdmin), 'key');
        $this->assertSame(['dashboard', 'live', 'schedule', 'tickets'], $superAdminTabs);

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Navigasi utama mobile')
            ->assertSee('Menu Modul Panel Management')
            ->assertSee('Pencarian cepat panel management')
            ->assertSee('Pengaturan')
            ->assertSee('Audit');

        // Operator bottom nav has Panduan as 4th tab and excludes restricted modules
        $operatorTabs = array_column(AdminNavigation::bottomNavItems($operator), 'key');
        $this->assertSame(['dashboard', 'live', 'schedule', 'help'], $operatorTabs);

        $this->actingAs($operator)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Navigasi utama mobile')
            ->assertSee('Panduan')
            ->assertDontSee('Pengaturan Kompetisi')
            ->assertDontSee('Audit Log &amp; Backup', false);
    }

    public function test_live_match_and_supporter_mobile_views_work_cleanly(): void
    {
        $superAdmin = User::where('email', 'superadmin@bosfest.local')->firstOrFail();

        // Live Match courtside mobile controls render
        $this->actingAs($superAdmin)
            ->get('/admin/live')
            ->assertOk()
            ->assertSee('Aksi')
            ->assertSee('Kontrol')
            ->assertSee('Linimasa')
            ->assertSee('DSP')
            ->assertSee('Mulai Kick-Off');

        // Supporter mobile view renders & +/- stepper action works with clamping at 0
        $this->actingAs($superAdmin)
            ->get('/admin/supporter')
            ->assertOk()
            ->assertSee('Tambah Sekolah')
            ->assertSee('Total Skor:');

        Livewire::actingAs($superAdmin)
            ->test(SupporterGrid::class)
            ->call('adjustScore', 0, 'attendance', 5)
            ->assertSet('rows.0.attendance', 5)
            ->assertSet('isDirty', true)
            ->call('adjustScore', 0, 'attendance', -10)
            ->assertSet('rows.0.attendance', 0);
    }
}
