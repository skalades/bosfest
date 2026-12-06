<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MatchPhase;
use App\Enums\MatchStatus;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $tournament = Tournament::current();
        $matches = $tournament ? $tournament->matches()->with(['homeTeam', 'awayTeam'])->withCount('events')->get() : collect();
        $user = auth()->user();

        $matchCount = $matches->count();
        $approvedCount = $matches->where('is_approved', true)->count();
        $liveCount = $matches->where('status', MatchStatus::LIVE)->count();
        $scheduledCount = $matches->whereNotNull('scheduled_date')->count();
        $totalGoals = (int) ($matches->sum('home_score') + $matches->sum('away_score'));
        $progressPercent = $matchCount > 0 ? (int) round(($approvedCount / $matchCount) * 100) : 0;

        $ticketStats = $tournament
            ? $tournament->ticketBookings()
                ->reorder()
                ->selectRaw(
                    'COUNT(*) as total, SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as pending',
                    [TicketStatus::AWAITING_PAYMENT->value, TicketStatus::AWAITING_VERIFICATION->value]
                )
                ->first()
            : null;

        $ticketsCount = (int) ($ticketStats->total ?? 0);
        $pendingTicketsCount = (int) ($ticketStats->pending ?? 0);

        $scopedMatches = $user->hasRole('operator_live_match') && ! $user->hasRole('super_admin')
            ? $matches->whereIn('id', $user->assignedMatches()->pluck('matches.id'))
            : $matches;

        $upcoming = $scopedMatches
            ->sortBy(fn ($m) => match (true) {
                $m->status === MatchStatus::LIVE => 0,
                ! $m->is_approved => 1,
                default => 2,
            })
            ->take(8)
            ->values();

        $phaseProgress = collect(MatchPhase::cases())->map(function (MatchPhase $phase) use ($matches) {
            $group = $matches->where('phase', $phase);
            $total = $group->count();
            $approved = $group->where('is_approved', true)->count();

            return [
                'label' => $phase->label(),
                'total' => $total,
                'approved' => $approved,
                'scheduled' => $group->whereNotNull('scheduled_date')->count(),
                'goals' => (int) ($group->sum('home_score') + $group->sum('away_score')),
                'percent' => $total > 0 ? (int) round(($approved / $total) * 100) : 0,
            ];
        });

        $recentLogs = ($tournament && $user->can('view_audit'))
            ? $tournament->auditLogs()->limit(6)->get()
            : collect();

        $staffCount = $user->can('manage_accounts') ? User::count() : null;
        $supporterPublished = $tournament ? (bool) $tournament->supporterBoard()->value('is_published') : false;

        return view('admin.dashboard', [
            'tournament' => $tournament,
            'teamCount' => $tournament ? $tournament->teams()->count() : 0,
            'matchCount' => $matchCount,
            'approvedCount' => $approvedCount,
            'liveCount' => $liveCount,
            'scheduledCount' => $scheduledCount,
            'totalGoals' => $totalGoals,
            'progressPercent' => $progressPercent,
            'ticketsCount' => $ticketsCount,
            'pendingTicketsCount' => $pendingTicketsCount,
            'upcoming' => $upcoming,
            'phaseProgress' => $phaseProgress,
            'recentLogs' => $recentLogs,
            'staffCount' => $staffCount,
            'supporterPublished' => $supporterPublished,
        ]);
    }

    public function live(Request $request): View
    {
        return view('admin.live', [
            'matchNumber' => $request->integer('match') ?: null,
        ]);
    }

    public function schedule(Request $request): View
    {
        return view('admin.schedule', [
            'initialQuery' => (string) $request->query('q', ''),
        ]);
    }

    public function supporter(): View
    {
        return view('admin.supporter');
    }

    public function statistics(): View
    {
        $tournament = Tournament::current();
        $matches = $tournament ? $tournament->matches()->get() : collect();

        $phaseSummary = collect(MatchPhase::cases())->map(function (MatchPhase $phase) use ($matches) {
            $group = $matches->where('phase', $phase);
            $total = $group->count();
            $approved = $group->where('is_approved', true)->count();

            return [
                'label' => $phase->label(),
                'total' => $total,
                'scheduled' => $group->whereNotNull('scheduled_date')->count(),
                'approved' => $approved,
                'goals' => (int) ($group->sum('home_score') + $group->sum('away_score')),
                'percent' => $total > 0 ? (int) round(($approved / $total) * 100) : 0,
            ];
        });

        return view('admin.statistics', [
            'teamCount' => $tournament ? $tournament->teams()->count() : 0,
            'matchCount' => $matches->count(),
            'liveCount' => $matches->where('status', MatchStatus::LIVE)->count(),
            'approvedCount' => $matches->where('is_approved', true)->count(),
            'totalGoals' => (int) ($matches->sum('home_score') + $matches->sum('away_score')),
            'phaseSummary' => $phaseSummary,
        ]);
    }

    public function help(): View
    {
        return view('admin.help');
    }
}
