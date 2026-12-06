<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\BracketController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MatchController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PublicPortalController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// PORTAL PUBLIK PENONTON (Read-only + Self-Service Ticket Booking)
// =========================================================================
Route::get('/', [PublicPortalController::class, 'home'])->name('public.home');
Route::get('/jadwal', [PublicPortalController::class, 'schedule'])->name('public.schedule');
Route::get('/bracket', [PublicPortalController::class, 'bracket'])->name('public.bracket');
Route::get('/best-supporter', [PublicPortalController::class, 'supporter'])->name('public.supporter');
Route::get('/tiket', [PublicPortalController::class, 'tickets'])->name('public.tickets');
Route::post('/tiket', [PublicPortalController::class, 'storeTicket'])
    ->middleware('throttle:10,1')
    ->name('public.tickets.store');
Route::get('/berita', [PublicPortalController::class, 'news'])->name('public.news');

// =========================================================================
// AUTENTIKASI PANITIA
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// =========================================================================
// PANEL INTERNAL PANITIA (/admin) — RBAC SERVER-SIDE
// =========================================================================
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/live', [DashboardController::class, 'live'])->name('live');
        Route::get('/jadwal', [DashboardController::class, 'schedule'])->name('schedule');
        Route::post('/pertandingan/{match}/reset', [MatchController::class, 'reset'])->name('matches.reset');
        Route::get('/bantuan', [DashboardController::class, 'help'])->name('help');

        Route::middleware('role:super_admin|admin|match_commissioner')->group(function () {
            Route::get('/bracket', [BracketController::class, 'index'])->name('bracket');
            Route::get('/pemain', [TeamController::class, 'players'])->name('players');
            Route::get('/laporan', [ReportController::class, 'index'])->name('report');
            Route::get('/laporan/{match}/pdf', [ReportController::class, 'pdf'])->name('report.pdf');
            Route::get('/statistik', [DashboardController::class, 'statistics'])->name('statistics');
        });

        Route::middleware('permission:edit_teams')->group(function () {
            Route::get('/tim', [TeamController::class, 'index'])->name('teams');
            Route::put('/tim/{team}', [TeamController::class, 'update'])->name('teams.update');
        });

        Route::middleware('permission:manage_supporter')->group(function () {
            Route::get('/supporter', [DashboardController::class, 'supporter'])->name('supporter');
        });

        Route::middleware('permission:manage_tickets')->group(function () {
            Route::get('/tiket', [TicketController::class, 'index'])->name('tickets');
            Route::post('/tiket', [TicketController::class, 'store'])->name('tickets.store');
            Route::patch('/tiket/{booking}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
            Route::get('/tiket/{booking}/bukti', [TicketController::class, 'paymentProof'])->name('tickets.proof');
        });

        Route::middleware('permission:manage_content')->group(function () {
            Route::get('/konten', [ContentController::class, 'index'])->name('content');
            Route::post('/konten/berita', [ContentController::class, 'storeNews'])->name('content.news.store');
            Route::delete('/konten/berita/{post}', [ContentController::class, 'destroyNews'])->name('content.news.destroy');
            Route::post('/konten/galeri', [ContentController::class, 'storeGallery'])->name('content.gallery.store');
            Route::delete('/konten/galeri/{photo}', [ContentController::class, 'destroyGallery'])->name('content.gallery.destroy');
        });

        Route::middleware('permission:manage_accounts')->group(function () {
            Route::get('/akun', [AccountController::class, 'index'])->name('accounts');
            Route::post('/akun', [AccountController::class, 'storeUser'])->name('accounts.store');
            Route::patch('/akun/{user}/role', [AccountController::class, 'updateRole'])->name('accounts.role');
            Route::put('/akun/{user}/penugasan', [AccountController::class, 'updateAssignments'])->name('accounts.assignments');
            Route::put('/akun/catatan', [AccountController::class, 'updateNote'])->name('accounts.note');
        });

        Route::middleware('permission:manage_settings')->group(function () {
            Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings');
            Route::put('/pengaturan', [SettingsController::class, 'update'])->name('settings.update');
        });

        Route::middleware('permission:view_audit')->group(function () {
            Route::get('/audit', [AuditController::class, 'index'])->name('audit');
            Route::get('/audit/backup', [AuditController::class, 'downloadBackup'])->name('audit.backup');
        });
    });
