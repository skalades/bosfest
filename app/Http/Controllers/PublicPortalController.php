<?php

namespace App\Http\Controllers;

use App\Enums\MatchPhase;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\SupporterScore;
use App\Models\TicketBooking;
use App\Models\Tournament;
use App\Services\BracketService;
use App\Services\TicketBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function home(BracketService $bracket): View
    {
        $tournament = Tournament::current();
        $board = $tournament ? $bracket->buildBoardData($tournament, true) : ['podium' => []];

        $allMatches = $tournament
            ? $tournament->matches()->with(['homeTeam', 'awayTeam'])->get()
            : collect();

        $upcoming = $allMatches
            ->filter(fn (GameMatch $m) => $m->public_schedule && ! $m->is_approved)
            ->sortBy(fn (GameMatch $m) => [
                $m->scheduled_date ? 0 : 1,
                $m->scheduled_date?->format('Y-m-d') ?? '9999-12-31',
                $m->start_time ?? '99:99',
                $m->match_number,
            ])
            ->take(8)
            ->values();

        $featuredMatch = $allMatches
            ->first(fn (GameMatch $m) => in_array($m->status, [MatchStatus::LIVE, MatchStatus::PAUSED], true))
            ?? $upcoming->first()
            ?? $allMatches->first();

        $teams = $tournament
            ? $tournament->teams()->get()
            : collect();

        $latestNews = $tournament
            ? $tournament->newsPosts()->where('is_public', true)->take(3)->get()
            : collect();

        $galleryPhotos = $tournament
            ? $tournament->galleryPhotos()->where('is_public', true)->take(4)->get()
            : collect();

        $completedCount = $allMatches->where('is_approved', true)->count();
        $totalMatches = $allMatches->count();
        $liveCount = $allMatches->filter(fn (GameMatch $m) => in_array($m->status, [MatchStatus::LIVE, MatchStatus::PAUSED], true))->count();
        $totalGoals = $allMatches
            ->filter(fn (GameMatch $m) => $m->hasPlayed())
            ->sum(fn (GameMatch $m) => (int) $m->home_score + (int) $m->away_score);

        $phaseDefinitions = [
            ['phase' => MatchPhase::PRELIMINARY, 'range' => '#109–#112', 'desc' => 'Laga pembuka perebutan tiket 32 besar'],
            ['phase' => MatchPhase::ROUND_OF_32, 'range' => '#113–#128', 'desc' => 'Duel gugur perdana 32 sekolah terbaik'],
            ['phase' => MatchPhase::ROUND_OF_16, 'range' => '#129–#136', 'desc' => 'Pertarungan ketat menuju perempat final'],
            ['phase' => MatchPhase::QUARTER_FINAL, 'range' => '#137–#140', 'desc' => '8 tim tersisa berebut tiket semifinal'],
            ['phase' => MatchPhase::SEMI_FINAL, 'range' => '#141–#142', 'desc' => '4 raksasa futsal bertarung menuju puncak'],
            ['phase' => MatchPhase::FINAL, 'range' => '#143–#144', 'desc' => 'Perebutan Juara 3 & Grand Final STM CUP'],
        ];

        $phaseProgress = collect($phaseDefinitions)->map(function (array $def) use ($allMatches) {
            $phaseMatches = $def['phase'] === MatchPhase::FINAL
                ? $allMatches->filter(fn (GameMatch $m) => in_array($m->phase, [MatchPhase::THIRD_PLACE, MatchPhase::FINAL], true))
                : $allMatches->where('phase', $def['phase']);

            $total = $phaseMatches->count();
            $done = $phaseMatches->where('is_approved', true)->count();
            $live = $phaseMatches->filter(fn (GameMatch $m) => in_array($m->status, [MatchStatus::LIVE, MatchStatus::PAUSED], true))->count();

            return [
                'key' => $def['phase']->value,
                'label' => $def['phase']->label(),
                'range' => $def['range'],
                'desc' => $def['desc'],
                'total' => $total,
                'done' => $done,
                'live' => $live,
                'percent' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
            ];
        })->values();

        return view('public.home', [
            'tournament' => $tournament,
            'podium' => $board['podium'] ?? [],
            'upcoming' => $upcoming,
            'featuredMatch' => $featuredMatch,
            'teams' => $teams,
            'latestNews' => $latestNews,
            'galleryPhotos' => $galleryPhotos,
            'phaseProgress' => $phaseProgress,
            'stats' => [
                'teams' => $teams->count() ?: 36,
                'total_matches' => $totalMatches ?: 36,
                'completed_matches' => $completedCount,
                'live_matches' => $liveCount,
                'total_goals' => $totalGoals,
                'progress_percent' => $totalMatches > 0 ? (int) round(($completedCount / $totalMatches) * 100) : 0,
            ],
        ]);
    }

    public function schedule(Request $request): View
    {
        $tournament = Tournament::current();
        $phase = (string) $request->query('phase', '');
        $search = trim((string) $request->query('q', ''));

        $matches = $tournament
            ? $tournament->matches()
                ->with(['homeTeam', 'awayTeam'])
                ->where(function ($q) {
                    $q->where('public_schedule', true)->orWhere('public_result', true);
                })
                ->when($phase !== '', fn ($q) => $q->where('phase', $phase))
                ->get()
                ->filter(function (GameMatch $m) use ($search) {
                    if ($search === '') {
                        return true;
                    }
                    $text = mb_strtolower('#'.$m->match_number.' '.$m->teamDisplayName('home').' '.$m->teamDisplayName('away').' '.($m->venue ?? ''));

                    return str_contains($text, mb_strtolower($search));
                })
                ->values()
            : collect();

        return view('public.schedule', [
            'matches' => $matches,
            'phases' => MatchPhase::cases(),
            'phase' => $phase,
            'search' => $search,
        ]);
    }

    public function bracket(BracketService $bracket): View
    {
        $tournament = Tournament::current();
        $board = $tournament
            ? $bracket->buildBoardData($tournament, true)
            : ['cards' => [], 'wires' => [], 'labels' => [], 'podium' => []];

        return view('public.bracket', [
            'tournament' => $tournament,
            'board' => $board,
        ]);
    }

    public function supporter(): View
    {
        $tournament = Tournament::current();
        $board = $tournament?->supporterBoard()->with('scores')->first();

        return view('public.supporter', [
            'board' => $board,
            'categories' => SupporterScore::CATEGORIES,
        ]);
    }

    public function tickets(Request $request): View
    {
        $tournament = Tournament::current();
        $matches = $tournament
            ? $tournament->matches()
                ->with(['homeTeam', 'awayTeam'])
                ->where('public_schedule', true)
                ->where('is_approved', false)
                ->get()
            : collect();

        $code = strtoupper(trim((string) $request->query('code', '')));
        $foundBooking = $code !== '' && $tournament
            ? TicketBooking::with('match.homeTeam', 'match.awayTeam')
                ->where('tournament_id', $tournament->id)
                ->where('booking_code', $code)
                ->first()
            : null;

        return view('public.tickets', [
            'tournament' => $tournament,
            'matches' => $matches,
            'code' => $code,
            'foundBooking' => $foundBooking,
        ]);
    }

    public function storeTicket(Request $request, TicketBookingService $service): RedirectResponse
    {
        $validated = $request->validate([
            'buyer_name' => ['required', 'string', 'max:120'],
            'buyer_contact' => ['required', 'string', 'max:60'],
            'match_id' => ['required', 'integer', 'exists:matches,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'payment_method' => ['required', 'in:Transfer rekening panitia,E-wallet panitia'],
            'payment_proof' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ]);

        $tournament = Tournament::current();
        if (! $tournament) {
            return back()->withErrors(['match_id' => 'Turnamen aktif belum tersedia untuk pemesanan tiket.']);
        }

        $match = GameMatch::where('tournament_id', $tournament->id)
            ->where('public_schedule', true)
            ->where('is_approved', false)
            ->where('status', '!=', MatchStatus::FINISHED->value)
            ->find($validated['match_id']);

        if (! $match) {
            return back()->withInput()->withErrors(['match_id' => 'Pertandingan tidak tersedia untuk pemesanan tiket.']);
        }

        // Store buyer transfer receipts on private (local) disk so PII/financial proofs are never publicly accessible.
        $proofPath = $request->hasFile('payment_proof')
            ? $request->file('payment_proof')->store('ticket-proofs', 'local')
            : null;

        $booking = $service->createBooking($tournament, $match, [
            ...$validated,
            'payment_proof_path' => $proofPath,
        ]);

        return redirect()->route('public.tickets', ['code' => $booking->booking_code])
            ->with('toast', "Booking berhasil! Simpan kode {$booking->booking_code} untuk verifikasi & pengambilan tiket fisik pada hari H.");
    }

    public function news(): View
    {
        $tournament = Tournament::current();

        return view('public.news', [
            'news' => $tournament ? $tournament->newsPosts()->where('is_public', true)->get() : collect(),
            'photos' => $tournament ? $tournament->galleryPhotos()->where('is_public', true)->get() : collect(),
        ]);
    }
}
