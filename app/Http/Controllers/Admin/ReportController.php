<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService): View
    {
        $tournament = Tournament::current();
        $matches = $tournament ? $tournament->matches()->with(['homeTeam', 'awayTeam'])->get() : collect();
        $selectedNumber = $request->integer('match', 109);
        $selected = $matches->firstWhere('match_number', $selectedNumber) ?? $matches->first();

        return view('admin.report', [
            'matches' => $matches,
            'report' => $selected ? $reportService->buildMatchReport($selected) : null,
        ]);
    }

    public function pdf(GameMatch $match, ReportService $reportService): Response
    {
        $report = $reportService->buildMatchReport($match);
        $pdf = Pdf::loadView('admin.report-pdf', ['report' => $report])
            ->setPaper('a4', 'landscape');

        return $pdf->download("laporan-pertandingan-match-{$match->match_number}.pdf");
    }
}
