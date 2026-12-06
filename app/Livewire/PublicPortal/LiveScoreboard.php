<?php

namespace App\Livewire\PublicPortal;

use App\Enums\MatchStatus;
use App\Models\Tournament;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class LiveScoreboard extends Component
{
    public static function cacheKey(int $tournamentId): string
    {
        return "bosfest.public_scoreboard.{$tournamentId}";
    }

    public static function clearCache(?int $tournamentId = null): void
    {
        $id = $tournamentId ?? Tournament::current()?->id;
        if ($id) {
            Cache::forget(self::cacheKey($id));
        }
    }

    public function render()
    {
        $tournament = Tournament::current();

        if (! $tournament) {
            return view('livewire.public-portal.live-scoreboard', [
                'liveMatches' => collect(),
                'recentResults' => collect(),
            ]);
        }

        $data = Cache::remember(self::cacheKey($tournament->id), now()->addSeconds(3), function () use ($tournament) {
            $liveMatches = $tournament->matches()
                ->with(['homeTeam', 'awayTeam'])
                ->whereIn('status', [MatchStatus::LIVE, MatchStatus::PAUSED])
                ->get();

            $recentResults = $tournament->matches()
                ->with(['homeTeam', 'awayTeam'])
                ->where('is_approved', true)
                ->where('public_result', true)
                ->latest('approved_at')
                ->take(6)
                ->get();

            return compact('liveMatches', 'recentResults');
        });

        return view('livewire.public-portal.live-scoreboard', $data);
    }
}
