<?php

namespace App\Livewire\Admin;

use App\Enums\MatchEventType;
use App\Enums\MatchStage;
use App\Enums\MatchStatus;
use App\Enums\UserRole;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Services\LiveMatchService;
use App\Services\SuspensionService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class LiveMatchConsole extends Component
{
    public ?int $selectedMatchId = null;

    public string $operatorSide = 'home';

    public ?int $homePlayerId = null;

    public ?int $homeSecondaryPlayerId = null;

    public ?int $awayPlayerId = null;

    public ?int $awaySecondaryPlayerId = null;

    public string $dspNote = '';

    public string $refereeNoteHome = '';

    public string $refereeNoteAway = '';

    // Inline score correction modal
    public bool $showCorrectionModal = false;

    public int $correctHome = 0;

    public int $correctAway = 0;

    public function mount(?int $matchNumber = null): void
    {
        $matches = $this->accessibleMatches();

        if ($matchNumber) {
            $found = $matches->firstWhere('match_number', $matchNumber);
            $this->selectedMatchId = $found?->id ?? $matches->first()?->id;
        } else {
            $this->selectedMatchId = $matches->first()?->id;
        }

        $this->syncSelectedMatchState();
    }

    #[On('match-updated')]
    public function refreshMatch(): void
    {
        $this->syncSelectedMatchState();
    }

    public function updatedSelectedMatchId(): void
    {
        $matches = $this->accessibleMatches();
        if ($this->selectedMatchId && ! $matches->contains('id', $this->selectedMatchId)) {
            $this->selectedMatchId = $matches->first()?->id;
            $this->dispatch('toast', message: 'Anda tidak memiliki akses ke pertandingan tersebut.', variant: 'error');
        }

        $this->syncSelectedMatchState();
    }

    protected function syncSelectedMatchState(): void
    {
        $match = $this->currentMatch();
        if (! $match) {
            return;
        }

        $this->dspNote = (string) ($match->dsp_note ?? '');
        $this->homePlayerId = $match->homeTeam?->players->first()?->id;
        $this->homeSecondaryPlayerId = $match->homeTeam?->players->skip(1)->first()?->id ?? $this->homePlayerId;
        $this->awayPlayerId = $match->awayTeam?->players->first()?->id;
        $this->awaySecondaryPlayerId = $match->awayTeam?->players->skip(1)->first()?->id ?? $this->awayPlayerId;
    }

    public function runAction(string $action, LiveMatchService $service): void
    {
        $match = $this->currentMatch();
        if (! $match) {
            return;
        }

        $ability = match (true) {
            $action === 'reset' => 'reset',
            in_array($action, ['approve', 'lock', 'correct'], true) => 'judge',
            default => 'operate',
        };

        if (! auth()->user()->can($ability, $match)) {
            $this->dispatch('toast', message: 'Anda tidak memiliki hak akses untuk tindakan ini.', variant: 'error');

            return;
        }

        if ($action === 'correct') {
            $this->correctHome = (int) $match->home_score;
            $this->correctAway = (int) $match->away_score;
            $this->showCorrectionModal = true;

            return;
        }

        try {
            match ($action) {
                'start' => $service->start($match, auth()->user()),
                'pause' => $service->pause($match, auth()->user()),
                'resume' => $service->resume($match, auth()->user()),
                'finish' => $service->finish($match, auth()->user()),
                'reset' => $service->reset($match, auth()->user()),
                'first_half' => $service->setStage($match, MatchStage::FIRST_HALF, auth()->user()),
                'half_time' => $service->setStage($match, MatchStage::HALF_TIME, auth()->user()),
                'second_half' => $service->setStage($match, MatchStage::SECOND_HALF, auth()->user()),
                'extra_time' => $service->setStage($match, MatchStage::EXTRA_TIME, auth()->user()),
                'penalties' => $service->setStage($match, MatchStage::PENALTIES, auth()->user()),
                'approve' => $service->approve($match, auth()->user()),
                'lock' => $service->toggleLock($match, auth()->user()),
                default => null,
            };

            if ($action === 'reset') {
                $this->refereeNoteHome = '';
                $this->refereeNoteAway = '';
                $this->dispatch('match-updated');
                $this->dispatch('toast', message: "Pertandingan Match #{$match->match_number} berhasil direset ke kondisi awal.");

                return;
            }

            $this->dispatch('toast', message: "Aksi '{$action}' pada Match #{$match->match_number} tersimpan.");
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?? 'Tindakan gagal.', variant: 'error');
        }
    }

    public function submitCorrection(LiveMatchService $service): void
    {
        $match = $this->currentMatch();
        if (! $match || ! auth()->user()->can('judge', $match)) {
            return;
        }

        try {
            $service->correctScore($match, max(0, $this->correctHome), max(0, $this->correctAway), auth()->user());
            $this->showCorrectionModal = false;
            $this->dispatch('toast', message: "Skor Match #{$match->match_number} dikoreksi. Silakan sahkan kembali.");
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?? 'Gagal mengoreksi skor.', variant: 'error');
        }
    }

    public function recordEvent(string $side, string $eventType, LiveMatchService $service): void
    {
        $match = $this->currentMatch();
        if (! $match || ! auth()->user()->can('operate', $match)) {
            $this->dispatch('toast', message: 'Akses operator ditolak.', variant: 'error');

            return;
        }

        if (! in_array($side, ['home', 'away'], true)) {
            return;
        }

        $type = MatchEventType::tryFrom($eventType);
        if (! $type) {
            return;
        }

        $playerId = $side === 'home' ? $this->homePlayerId : $this->awayPlayerId;
        $secondaryId = $side === 'home' ? $this->homeSecondaryPlayerId : $this->awaySecondaryPlayerId;
        $extraNote = $type === MatchEventType::REFEREE_NOTE
            ? trim($side === 'home' ? $this->refereeNoteHome : $this->refereeNoteAway)
            : null;

        if ($type === MatchEventType::REFEREE_NOTE && $extraNote === '') {
            $this->dispatch('toast', message: 'Tulis catatan wasit terlebih dahulu di kolom catatan.', variant: 'error');

            return;
        }

        try {
            $service->recordEvent($match, $side, $type, $playerId, $secondaryId, $extraNote, auth()->user());
            if ($type === MatchEventType::REFEREE_NOTE) {
                if ($side === 'home') {
                    $this->refereeNoteHome = '';
                } else {
                    $this->refereeNoteAway = '';
                }
            }
            $this->dispatch('toast', message: "Kejadian '{$type->label()}' tercatat.");
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?? 'Gagal mencatat kejadian.', variant: 'error');
        }
    }

    public function undoEvent(int $eventId, LiveMatchService $service): void
    {
        $match = $this->currentMatch();
        if (! $match || ! auth()->user()->can('operate', $match)) {
            $this->dispatch('toast', message: 'Akses operator ditolak.', variant: 'error');

            return;
        }

        try {
            $service->undoEvent($match, $eventId, auth()->user());
            $this->dispatch('toast', message: 'Kejadian dibatalkan dan skor diperbarui.');
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?? 'Gagal membatalkan kejadian.', variant: 'error');
        }
    }

    public function saveDsp(LiveMatchService $service): void
    {
        $match = $this->currentMatch();
        if (! $match || ! auth()->user()->can('editDsp', $match)) {
            $this->dispatch('toast', message: 'Tidak memiliki izin mengedit DSP.', variant: 'error');

            return;
        }

        try {
            $service->saveDsp($match, $this->dspNote, auth()->user());
            $this->dispatch('toast', message: 'Catatan DSP berhasil disimpan.');
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?? 'DSP terkunci.', variant: 'error');
        }
    }

    protected function accessibleMatches(): Collection
    {
        $tournament = Tournament::current();
        if (! $tournament) {
            return collect();
        }

        $user = auth()->user();
        $query = $tournament->matches()->with(['homeTeam', 'awayTeam']);

        if ($user->hasRole(UserRole::OPERATOR_LIVE_MATCH->value) && ! $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            $assignedIds = $user->assignedMatches()->pluck('matches.id');
            $query->whereIn('id', $assignedIds);
        }

        return $query->get();
    }

    protected function currentMatch(?Collection $accessible = null): ?GameMatch
    {
        if (! $this->selectedMatchId) {
            return null;
        }

        $tournament = Tournament::current();
        if (! $tournament) {
            return null;
        }

        // Enforce tenant & operator-assignment scope to prevent Livewire property tampering (IDOR).
        if ($accessible !== null) {
            if (! $accessible->contains('id', $this->selectedMatchId)) {
                return null;
            }
        } else {
            $user = auth()->user();
            if ($user && $user->hasRole(UserRole::OPERATOR_LIVE_MATCH->value) && ! $user->hasRole(UserRole::SUPER_ADMIN->value)) {
                $isAssigned = $user->assignedMatches()->where('matches.id', $this->selectedMatchId)->exists();
                if (! $isAssigned) {
                    return null;
                }
            }
        }

        return GameMatch::where('tournament_id', $tournament->id)
            ->with([
                'tournament',
                'homeTeam.players',
                'homeTeam.officials',
                'awayTeam.players',
                'awayTeam.officials',
                'events',
            ])
            ->find($this->selectedMatchId);
    }

    public function render(SuspensionService $suspension)
    {
        $matches = $this->accessibleMatches();
        $match = $this->currentMatch($matches);
        $suspensions = [];

        if ($match) {
            $players = collect()
                ->merge($match->homeTeam?->players ?? collect())
                ->merge($match->awayTeam?->players ?? collect());

            $evaluated = $suspension->evaluatePlayers($players, $match->tournament, $match);
            foreach ($evaluated as $playerId => $eval) {
                if ($eval['yellow_cards'] > 0 || $eval['red_cards'] > 0) {
                    $suspensions[$playerId] = $eval;
                }
            }
        }

        return view('livewire.admin.live-match-console', [
            'matches' => $matches,
            'match' => $match,
            'suspensions' => $suspensions,
            'isLive' => $match?->status === MatchStatus::LIVE,
        ]);
    }
}
