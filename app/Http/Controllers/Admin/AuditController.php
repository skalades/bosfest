<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $tournament = Tournament::current();
        $search = trim((string) $request->query('q', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $logs = $tournament
            ? $tournament->auditLogs()
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($sub) use ($search) {
                        $sub->where('action', 'like', "%{$search}%")
                            ->orWhere('actor_name', 'like', "%{$search}%")
                            ->orWhere('ip_address', 'like', "%{$search}%");
                    });
                })
                ->when($roleFilter !== '', fn ($query) => $query->where('role_name', $roleFilter))
                ->paginate(30)
                ->withQueryString()
            : collect();

        $totalLogs = $tournament ? $tournament->auditLogs()->count() : 0;
        $todayLogs = $tournament ? $tournament->auditLogs()->whereDate('created_at', today())->count() : 0;
        $availableRoles = $tournament
            ? $tournament->auditLogs()->reorder()->whereNotNull('role_name')->distinct()->pluck('role_name')->filter()->values()
            : collect();

        return view('admin.audit', [
            'logs' => $logs,
            'tournament' => $tournament,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'totalLogs' => $totalLogs,
            'todayLogs' => $todayLogs,
            'availableRoles' => $availableRoles,
        ]);
    }

    public function downloadBackup(AuditService $audit): Response
    {
        $tournament = Tournament::current();
        if (! $tournament) {
            abort(404, 'Turnamen aktif belum tersedia.');
        }

        $snapshot = $audit->buildBackupSnapshot($tournament);
        $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $filename = 'bosfest-backup-'.($tournament->slug ?? 'tournament').'-'.now()->format('Ymd-His').'.json';

        $audit->log('Mengunduh snapshot backup JSON turnamen', auth()->user(), $tournament);

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
