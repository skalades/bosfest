<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        $tournament = Tournament::current();
        $users = User::with(['roles', 'assignedMatches'])->orderBy('id')->get();
        $matches = $tournament ? $tournament->matches()->get() : collect();

        return view('admin.accounts', [
            'tournament' => $tournament,
            'users' => $users,
            'roles' => UserRole::cases(),
            'matches' => $matches,
        ]);
    }

    public function storeUser(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'role' => ['required', 'in:'.implode(',', UserRole::values())],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);
        $user->syncRoles([$validated['role']]);

        $audit->log("Membuat akun panitia {$user->email} ({$validated['role']})", $request->user(), null, $user);

        return back()->with('toast', "Akun {$user->name} berhasil dibuat.");
    }

    public function updateRole(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:'.implode(',', UserRole::values())],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== UserRole::SUPER_ADMIN->value) {
            return back()->withErrors(['role' => 'Super Admin tidak dapat menurunkan peran akun sendiri.']);
        }

        $user->syncRoles([$validated['role']]);
        $audit->log("Mengubah peran {$user->email} ke {$validated['role']}", $request->user(), null, $user);

        return back()->with('toast', "Peran {$user->name} diperbarui.");
    }

    public function updateAssignments(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'match_numbers' => ['nullable', 'string', 'max:255'],
        ]);

        $tournament = Tournament::current();
        $validNumbers = $tournament
            ? GameMatch::where('tournament_id', $tournament->id)->pluck('match_number')->map(fn ($n) => (int) $n)->all()
            : [];

        $raw = trim((string) ($validated['match_numbers'] ?? ''));
        $numbers = [];

        if ($raw !== '') {
            $parts = array_filter(array_map('trim', explode(',', $raw)));
            foreach ($parts as $p) {
                if (! ctype_digit($p) || ! in_array((int) $p, $validNumbers, true)) {
                    $rangeLabel = count($validNumbers) > 0 ? min($validNumbers).'–'.max($validNumbers) : '-';

                    return back()->withErrors(['match_numbers' => "Nomor laga '{$p}' tidak valid. Gunakan angka {$rangeLabel} dipisahkan koma."]);
                }
                $numbers[] = (int) $p;
            }
        }

        $matchIds = $tournament && count($numbers) > 0
            ? GameMatch::where('tournament_id', $tournament->id)->whereIn('match_number', $numbers)->pluck('id')->all()
            : [];

        $user->assignedMatches()->sync($matchIds);
        $audit->log("Memperbarui penugasan laga operator {$user->name}: ".($raw ?: 'kosong'), $request->user(), $tournament, $user);

        return back()->with('toast', "Penugasan laga untuk {$user->name} berhasil disimpan.");
    }

    public function updateNote(Request $request, AuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'accounts_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $tournament = Tournament::current();
        $tournament?->update(['accounts_note' => $validated['accounts_note'] ?? '']);
        $audit->log('Memperbarui catatan penugasan personel panitia', $request->user(), $tournament);

        return back()->with('toast', 'Catatan personel panitia tersimpan.');
    }
}
