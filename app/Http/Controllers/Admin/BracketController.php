<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Services\BracketService;
use Illuminate\View\View;

class BracketController extends Controller
{
    public function index(BracketService $bracket): View
    {
        $tournament = Tournament::current();
        $board = $tournament
            ? $bracket->buildBoardData($tournament, false)
            : ['cards' => [], 'wires' => [], 'labels' => [], 'podium' => []];

        return view('admin.bracket', [
            'tournament' => $tournament,
            'board' => $board,
        ]);
    }
}
