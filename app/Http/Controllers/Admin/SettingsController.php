<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings', [
            'tournament' => Tournament::current(),
        ]);
    }

    public function update(Request $request, AuditService $audit): RedirectResponse
    {
        $tournament = Tournament::current();
        if (! $tournament) {
            return back()->withErrors(['name' => 'Turnamen aktif belum tersedia.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'logo_url' => ['nullable', 'url:https', 'max:500'],
            'logo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'theme_font' => ['required', 'string', Rule::in(array_keys(Tournament::ALLOWED_FONTS))],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'half_duration' => ['required', 'integer', 'min:1', 'max:90'],
            'break_duration' => ['required', 'integer', 'min:0', 'max:60'],
            'extra_duration' => ['required', 'integer', 'min:0', 'max:30'],
            'penalty_kickers' => ['required', 'integer', 'min:1', 'max:15'],
            'extra_kickers' => ['required', 'integer', 'min:0', 'max:10'],
            'yellow_card_limit' => ['required', 'integer', 'min:1', 'max:10'],
            'red_card_suspension' => ['required', 'integer', 'min:1', 'max:10'],
            'payment_account_info' => ['nullable', 'string', 'max:500'],
            'show_photos' => ['required', 'boolean'],
            'show_timer' => ['required', 'boolean'],
        ]);

        $oldLogoPath = $tournament->logo_path;
        $logoPath = $oldLogoPath;
        if ($request->hasFile('logo_file')) {
            $logoPath = $request->file('logo_file')->store('tournament-logos', 'public');
        } elseif (! empty($validated['logo_url'])) {
            $logoPath = $validated['logo_url'];
        }

        if ($logoPath !== $oldLogoPath && $oldLogoPath && ! str_starts_with($oldLogoPath, 'http://') && ! str_starts_with($oldLogoPath, 'https://')) {
            Storage::disk('public')->delete($oldLogoPath);
        }

        $tournament->update([
            'name' => $validated['name'],
            'subtitle' => $validated['subtitle'] ?? null,
            'logo_path' => $logoPath,
            'theme_font' => $validated['theme_font'],
            'primary_color' => $validated['primary_color'],
            'half_duration' => $validated['half_duration'],
            'break_duration' => $validated['break_duration'],
            'extra_duration' => $validated['extra_duration'],
            'penalty_kickers' => $validated['penalty_kickers'],
            'extra_kickers' => $validated['extra_kickers'],
            'yellow_card_limit' => $validated['yellow_card_limit'],
            'red_card_suspension' => $validated['red_card_suspension'],
            'payment_account_info' => $validated['payment_account_info'] ?? null,
            'show_photos' => (bool) $validated['show_photos'],
            'show_timer' => (bool) $validated['show_timer'],
        ]);

        $audit->log('Memperbarui pengaturan kompetisi', $request->user(), $tournament, $tournament);

        return back()->with('toast', 'Pengaturan kompetisi berhasil disimpan.');
    }
}
