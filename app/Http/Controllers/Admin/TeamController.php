<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\Tournament;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(): View
    {
        $tournament = Tournament::current();
        $teams = $tournament
            ? $tournament->teams()->withCount('players')->with('officials')->get()
            : collect();

        return view('admin.teams', [
            'teams' => $teams,
        ]);
    }

    public function players(Request $request): View
    {
        $tournament = Tournament::current();
        $teams = $tournament ? $tournament->teams()->with(['players', 'officials'])->get() : collect();
        $selectedSlot = $request->integer('slot', 1);
        $selectedTeam = $teams->firstWhere('slot_number', $selectedSlot) ?? $teams->first();

        return view('admin.players', [
            'teams' => $teams,
            'selectedTeam' => $selectedTeam,
        ]);
    }

    public function update(Request $request, Team $team, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'logo_url' => ['nullable', 'url:https', 'max:500'],
            'logo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'players' => ['required', 'string'],
            'officials' => ['required', 'string'],
        ]);

        $playerLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $validated['players']) ?: [])));
        $officialLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $validated['officials']) ?: [])));

        if (count($playerLines) !== 12) {
            return back()->withInput()->withErrors(['players' => 'Isi tepat 12 nama lengkap pemain (satu per baris; 5 utama, 7 cadangan). Saat ini: '.count($playerLines).'.']);
        }

        if (count($officialLines) !== 3) {
            return back()->withInput()->withErrors(['officials' => 'Isi tepat 3 nama official (Manager, Head Coach, Official; satu per baris). Saat ini: '.count($officialLines).'.']);
        }

        $oldLogoPath = $team->logo_path;
        $logoPath = $oldLogoPath;
        if ($request->hasFile('logo_file')) {
            $logoPath = $request->file('logo_file')->store('team-logos', 'public');
        } elseif (array_key_exists('logo_url', $validated) && $validated['logo_url'] !== null) {
            $logoPath = $validated['logo_url'];
        }

        if ($logoPath !== $oldLogoPath && $oldLogoPath && ! str_starts_with($oldLogoPath, 'http://') && ! str_starts_with($oldLogoPath, 'https://')) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        DB::transaction(function () use ($team, $validated, $logoPath, $playerLines, $officialLines) {
            $team->update([
                'name' => $validated['name'],
                'logo_path' => $logoPath,
            ]);

            foreach ($playerLines as $idx => $fullName) {
                $order = $idx + 1;
                $team->players()->updateOrCreate(
                    ['order_no' => $order],
                    [
                        'full_name' => $fullName,
                        'is_starter' => $order <= 5,
                    ]
                );
            }

            $roles = [1 => 'manager', 2 => 'head_coach', 3 => 'official'];
            foreach ($officialLines as $idx => $fullName) {
                $order = $idx + 1;
                $team->officials()->updateOrCreate(
                    ['order_no' => $order],
                    [
                        'role' => $roles[$order],
                        'full_name' => $fullName,
                    ]
                );
            }
        });

        $audit->log("Memperbarui data tim Slot {$team->slot_number}: {$team->name}", $request->user(), $team->tournament, $team);

        return redirect()->route('admin.players', ['slot' => $team->slot_number])
            ->with('toast', "Data tim {$team->name} berhasil disimpan.");
    }
}
