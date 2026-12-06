<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Services\LiveMatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MatchController extends Controller
{
    public function reset(Request $request, GameMatch $match, LiveMatchService $liveMatch): RedirectResponse
    {
        $tournament = Tournament::current();
        abort_unless($tournament && $match->tournament_id === $tournament->id, 404);
        abort_unless($request->user()->can('reset', $match), 403);

        try {
            $liveMatch->reset($match, $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('toast', "Pertandingan Match #{$match->match_number} berhasil direset ke kondisi awal.");
    }
}
