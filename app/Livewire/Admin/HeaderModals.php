<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Services\LiveMatchService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class HeaderModals extends Component
{
    public bool $showWinnerModal = false;

    public bool $showPublicationModal = false;

    // Winner modal state
    public ?int $winnerMatchId = null;

    public string $winnerChoice = '';

    public ?int $penHome = null;

    public ?int $penAway = null;

    public string $actorName = '';

    public string $reason = '';

    // Publication modal state
    public ?int $pubMatchId = null;

    public bool $publicSchedule = false;

    public bool $publicResult = false;

    public function mount(): void
    {
        $this->actorName = auth()->user()?->name ?? '';
    }

    #[On('open-winner-modal')]
    public function openWinnerModal(?int $matchId = null): void
    {
        if (! auth()->user()?->can('override_winner')) {
            return;
        }

        $this->resetValidation();
        $this->showPublicationModal = false;
        $this->showWinnerModal = true;

        $allowed = $this->allowedMatches();
        $target = $matchId ? $allowed->firstWhere('id', $matchId) : null;

        $this->winnerMatchId = $target?->id ?? $allowed->first()?->id;
        $this->winnerChoice = '';
        $this->penHome = null;
        $this->penAway = null;
        $this->reason = '';
        $this->actorName = auth()->user()->name;
    }

    #[On('open-publication-modal')]
    public function openPublicationModal(?int $matchId = null): void
    {
        if (! auth()->user()?->can('manage_publication')) {
            return;
        }

        $this->resetValidation();
        $this->showWinnerModal = false;
        $this->showPublicationModal = true;

        $all = $this->allMatches();
        $target = $matchId ? $all->firstWhere('id', $matchId) : null;

        $this->pubMatchId = $target?->id ?? $all->first()?->id;
        $this->loadPublicationState();
    }

    public function updatedPubMatchId(): void
    {
        if (! auth()->user()?->can('manage_publication')) {
            return;
        }

        $this->loadPublicationState();
    }

    protected function loadPublicationState(): void
    {
        $tournament = Tournament::current();
        $match = ($this->pubMatchId && $tournament)
            ? GameMatch::where('tournament_id', $tournament->id)->find($this->pubMatchId)
            : null;
        $this->publicSchedule = (bool) $match?->public_schedule;
        $this->publicResult = (bool) $match?->public_result;
    }

    public function saveWinner(LiveMatchService $service): void
    {
        $user = auth()->user();
        if (! $user || ! $user->can('override_winner')) {
            $this->dispatch('toast', message: 'Anda tidak memiliki akses untuk menetapkan pemenang laga ini.', variant: 'error');

            return;
        }

        $this->validate([
            'winnerMatchId' => ['required', 'integer', 'exists:matches,id'],
            'winnerChoice' => ['required', 'in:home,away,penalty,postponed,none'],
            'actorName' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'winnerMatchId.required' => 'Pilih pertandingan terlebih dahulu.',
            'winnerChoice.required' => 'Pilih keputusan pertandingan.',
            'actorName.required' => 'Isi nama pengguna yang mengubah.',
            'reason.required' => 'Isi alasan perubahan.',
        ]);

        $tournament = Tournament::current();
        $match = $tournament
            ? GameMatch::where('tournament_id', $tournament->id)
                ->with(['homeTeam', 'awayTeam', 'tournament'])
                ->find($this->winnerMatchId)
            : null;

        if (! $match || ! $user->can('overrideWinner', $match)) {
            $this->dispatch('toast', message: 'Anda tidak memiliki akses untuk menetapkan pemenang laga ini.', variant: 'error');

            return;
        }

        try {
            $service->overrideWinner($match, [
                'choice' => $this->winnerChoice,
                'pen_home' => $this->penHome,
                'pen_away' => $this->penAway,
                'actor_name' => $this->actorName,
                'reason' => $this->reason,
            ], $user);

            $this->reason = '';
            $this->winnerChoice = '';
            $this->dispatch('match-updated');
            $this->dispatch('toast', message: "Keputusan Match #{$match->match_number} tersimpan dan bracket diperbarui.");
        } catch (ValidationException $e) {
            $this->addError('winnerChoice', collect($e->errors())->flatten()->first() ?? 'Gagal menyimpan keputusan.');
        }
    }

    public function savePublication(LiveMatchService $service): void
    {
        $user = auth()->user();
        if (! $user || ! $user->can('manage_publication')) {
            $this->dispatch('toast', message: 'Akses ditolak.', variant: 'error');

            return;
        }

        $tournament = Tournament::current();
        $match = ($this->pubMatchId && $tournament)
            ? GameMatch::where('tournament_id', $tournament->id)->with('tournament')->find($this->pubMatchId)
            : null;

        if (! $match || ! $user->can('managePublication', $match)) {
            $this->dispatch('toast', message: 'Akses ditolak atau pertandingan tidak ditemukan.', variant: 'error');

            return;
        }

        try {
            $service->updatePublication($match, $this->publicSchedule, $this->publicResult, $user);
            $this->dispatch('match-updated');
            $this->dispatch('toast', message: "Status publikasi Match #{$match->match_number} diperbarui.");
            $this->showPublicationModal = false;
        } catch (ValidationException $e) {
            $this->addError('publicResult', collect($e->errors())->flatten()->first() ?? 'Gagal memperbarui publikasi.');
        }
    }

    public function closeModals(): void
    {
        $this->showWinnerModal = false;
        $this->showPublicationModal = false;
    }

    protected function allMatches(): Collection
    {
        $tournament = Tournament::current();

        return $tournament
            ? $tournament->matches()->with(['homeTeam', 'awayTeam'])->get()
            : collect();
    }

    protected function allowedMatches(): Collection
    {
        $user = auth()->user();
        if (! $user || ! $user->can('override_winner')) {
            return collect();
        }

        $matches = $this->allMatches();

        if ($user->hasRole(UserRole::OPERATOR_LIVE_MATCH->value) && ! $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            $assignedIds = $user->assignedMatches()->pluck('matches.id')->all();

            return $matches->whereIn('id', $assignedIds)->values();
        }

        return $matches;
    }

    public function render()
    {
        // Lazy-load modal data ONLY when a modal is open to avoid wasted SQL queries on every admin page.
        $allowedMatches = $this->showWinnerModal ? $this->allowedMatches() : collect();
        $allMatches = $this->showPublicationModal ? $this->allMatches() : collect();

        $selectedWinnerMatch = null;
        if ($this->showWinnerModal && $this->winnerMatchId && $allowedMatches->contains('id', $this->winnerMatchId)) {
            $selectedWinnerMatch = GameMatch::with(['homeTeam', 'awayTeam', 'winnerHistories'])
                ->find($this->winnerMatchId);
        }

        return view('livewire.admin.header-modals', [
            'allowedMatches' => $allowedMatches,
            'allMatches' => $allMatches,
            'selectedWinnerMatch' => $selectedWinnerMatch,
        ]);
    }
}
