<?php

namespace App\Livewire\Admin;

use App\Enums\MatchPhase;
use App\Enums\MatchStatus;
use App\Enums\UserRole;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Services\LiveMatchService;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

class ScheduleManager extends Component
{
    // View mode & filters
    public string $viewMode = 'list'; // list | calendar

    public string $search = '';

    public string $filterDate = '';

    public string $filterPhase = '';

    public string $filterVenue = '';

    public string $filterStatus = '';

    // Single match editor
    public ?int $selectedMatchId = null;

    public string $scheduledDate = '';

    public string $startTime = '';

    public string $endTime = '';

    public int $durationMinutes = 50;

    public string $venue = '';

    public string $timezone = 'Asia/Jakarta';

    public string $status = 'unscheduled';

    // Bulk scheduler
    public int $bulkFrom = 109;

    public int $bulkTo = 112;

    public string $bulkDate = '';

    public string $bulkStart = '08:00';

    public int $bulkDuration = 50;

    public int $bulkInterval = 10;

    public int $bulkBreakAfter = 0;

    public int $bulkBreakDuration = 0;

    public string $bulkVenue = 'Lapangan Utama SMKN 2 Garut';

    public string $bulkTimezone = 'Asia/Jakarta';

    public function mount(?string $initialQuery = null): void
    {
        $this->search = (string) ($initialQuery ?? request('q', ''));
        $this->bulkDate = now()->format('Y-m-d');

        $tournament = Tournament::current();
        $first = $tournament?->matches()->first();
        if ($first) {
            $this->bulkFrom = (int) $first->match_number;
            $this->bulkTo = (int) min($first->match_number + 3, $tournament->matches()->max('match_number') ?? $first->match_number);
            $this->selectMatch($first->id);
        }
    }

    #[On('match-updated')]
    public function refreshList(): void
    {
        // Trigger Livewire re-render
    }

    public function selectMatch(int $matchId): void
    {
        $tournament = Tournament::current();
        if (! $tournament) {
            return;
        }

        $match = GameMatch::where('tournament_id', $tournament->id)->find($matchId);
        if (! $match) {
            return;
        }

        $user = auth()->user();
        if ($user && $user->hasRole(UserRole::OPERATOR_LIVE_MATCH->value) && ! $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            if (! $user->isAssignedToMatch($match)) {
                $this->dispatch('toast', message: 'Anda tidak ditugaskan pada pertandingan ini.', variant: 'error');

                return;
            }
        }

        $this->selectedMatchId = $match->id;
        $this->scheduledDate = $match->scheduled_date?->format('Y-m-d') ?? '';
        $this->startTime = $match->start_time ?? '';
        $this->endTime = $match->end_time ?? '';
        $this->venue = $match->venue ?? '';
        $this->timezone = $match->timezone ?? 'Asia/Jakarta';
        $this->status = $match->status->value;
        $this->resetValidation();
    }

    public function calculateEndTime(): void
    {
        if (! $this->scheduledDate || ! $this->startTime || $this->durationMinutes < 1) {
            return;
        }

        try {
            $end = Carbon::createFromFormat('Y-m-d H:i', $this->scheduledDate.' '.$this->startTime)
                ->addMinutes($this->durationMinutes);
            $this->endTime = $end->format('H:i');
        } catch (\Throwable) {
            // ignore invalid partial input
        }
    }

    public function saveSingle(ScheduleService $service): void
    {
        $tournament = Tournament::current();
        $match = ($this->selectedMatchId && $tournament)
            ? GameMatch::where('tournament_id', $tournament->id)->with('tournament')->find($this->selectedMatchId)
            : null;

        if (! $match || ! auth()->user()->can('editSchedule', $match)) {
            $this->dispatch('toast', message: 'Akses ditolak.', variant: 'error');

            return;
        }

        try {
            $service->saveSingle($match, [
                'scheduled_date' => $this->scheduledDate,
                'start_time' => $this->startTime,
                'end_time' => $this->endTime,
                'venue' => $this->venue,
                'timezone' => $this->timezone,
                'status' => $this->status,
            ], auth()->user());

            $this->dispatch('toast', message: "Jadwal Match #{$match->match_number} berhasil disimpan.");
        } catch (ValidationException $e) {
            $this->addError('schedule', collect($e->errors())->flatten()->first() ?? 'Gagal menyimpan jadwal.');
        }
    }

    public function applyBulk(ScheduleService $service): void
    {
        if (! auth()->user()->can('edit_schedule')) {
            $this->dispatch('toast', message: 'Akses ditolak.', variant: 'error');

            return;
        }

        $tournament = Tournament::current();
        if (! $tournament) {
            return;
        }

        try {
            $count = $service->applyBulk($tournament, [
                'from' => $this->bulkFrom,
                'to' => $this->bulkTo,
                'date' => $this->bulkDate,
                'start_time' => $this->bulkStart,
                'duration' => $this->bulkDuration,
                'interval' => $this->bulkInterval,
                'break_after' => $this->bulkBreakAfter,
                'break_duration' => $this->bulkBreakDuration,
                'venue' => $this->bulkVenue,
                'timezone' => $this->bulkTimezone,
            ], auth()->user());

            if ($this->selectedMatchId) {
                $this->selectMatch($this->selectedMatchId);
            }

            $this->dispatch('toast', message: "Jadwal berhasil diterapkan ke {$count} pertandingan.");
        } catch (ValidationException $e) {
            $this->addError('bulk', collect($e->errors())->flatten()->first() ?? 'Gagal menerapkan jadwal massal.');
        }
    }

    public function publishSchedule(ScheduleService $service): void
    {
        if (! auth()->user()->can('publish_schedule')) {
            $this->dispatch('toast', message: 'Akses ditolak.', variant: 'error');

            return;
        }

        $tournament = Tournament::current();
        if (! $tournament) {
            return;
        }

        try {
            $service->publishSchedule($tournament, auth()->user());
            $this->dispatch('toast', message: 'Jadwal resmi berhasil dipublikasikan ke Portal Publik.');
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?? 'Gagal memublikasikan jadwal.', variant: 'error');
        }
    }

    public function resetMatch(int $matchId, LiveMatchService $service): void
    {
        $tournament = Tournament::current();
        $match = $tournament
            ? GameMatch::where('tournament_id', $tournament->id)->with('tournament')->find($matchId)
            : null;

        if (! $match || ! auth()->user()->can('reset', $match)) {
            $this->dispatch('toast', message: 'Anda tidak memiliki hak akses untuk mereset pertandingan ini.', variant: 'error');

            return;
        }

        try {
            $service->reset($match, auth()->user());

            if ($this->selectedMatchId === $match->id) {
                $this->selectMatch($match->id);
            }

            $this->dispatch('match-updated');
            $this->dispatch('toast', message: "Pertandingan Match #{$match->match_number} berhasil direset ke kondisi awal.");
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?? 'Gagal mereset pertandingan.', variant: 'error');
        }
    }

    public function render(ScheduleService $service)
    {
        $tournament = Tournament::current();
        $user = auth()->user();

        $allTournamentMatches = $tournament
            ? $tournament->matches()->with(['homeTeam', 'awayTeam'])->withCount('events')->get()
            : collect();

        $allMatches = $allTournamentMatches;
        if ($user->hasRole(UserRole::OPERATOR_LIVE_MATCH->value) && ! $user->hasRole(UserRole::SUPER_ADMIN->value)) {
            $assignedIds = $user->assignedMatches()->pluck('matches.id')->all();
            $allMatches = $allTournamentMatches->whereIn('id', $assignedIds)->values();
        }

        $venues = $allMatches->pluck('venue')->filter()->unique()->sort()->values();

        $q = mb_strtolower(trim($this->search));
        $filtered = $allMatches->filter(function (GameMatch $m) use ($q) {
            if ($this->filterPhase !== '' && $m->phase->value !== $this->filterPhase) {
                return false;
            }
            if ($this->filterDate !== '' && ($m->scheduled_date?->format('Y-m-d') ?? '') !== $this->filterDate) {
                return false;
            }
            if ($this->filterVenue !== '' && ($m->venue ?? '') !== $this->filterVenue) {
                return false;
            }
            if ($this->filterStatus !== '' && $m->status->value !== $this->filterStatus) {
                return false;
            }
            if ($q !== '') {
                $haystack = mb_strtolower('#'.$m->match_number.' '.$m->match_number.' '.$m->phase->label().' '.$m->teamDisplayName('home').' '.$m->teamDisplayName('away').' '.($m->venue ?? ''));

                return str_contains($haystack, $q);
            }

            return true;
        })->values();

        $conflicts = [];
        if ($tournament) {
            foreach ($filtered as $m) {
                $c = $service->findVenueConflict(
                    $tournament,
                    $m->match_number,
                    $m->scheduled_date?->format('Y-m-d'),
                    $m->start_time,
                    $m->end_time,
                    $m->venue,
                    [],
                    $allTournamentMatches
                );
                if ($c !== null) {
                    $conflicts[$m->match_number] = $c;
                }
            }
        }

        $calendarDays = $filtered
            ->filter(fn (GameMatch $m) => $m->scheduled_date !== null)
            ->groupBy(fn (GameMatch $m) => $m->scheduled_date->format('Y-m-d'))
            ->sortKeys();

        $latestMatchUpdate = $allMatches->max('updated_at');
        $isPublished = $tournament?->schedule_published_at
            && (! $latestMatchUpdate || $tournament->schedule_published_at->gte($latestMatchUpdate));

        return view('livewire.admin.schedule-manager', [
            'tournament' => $tournament,
            'allMatches' => $allMatches,
            'selectedMatch' => $allMatches->firstWhere('id', $this->selectedMatchId),
            'canResetMatches' => $user->canAny(['operate_live_match', 'judge_match', 'override_winner']),
            'matches' => $filtered,
            'venues' => $venues,
            'conflicts' => $conflicts,
            'calendarDays' => $calendarDays,
            'isPublished' => $isPublished,
            'phases' => MatchPhase::cases(),
            'statuses' => MatchStatus::cases(),
        ]);
    }
}
