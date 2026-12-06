<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleService
{
    public function __construct(
        protected AuditService $audit
    ) {}

    /**
     * Find a conflicting match number on the same venue, date, and overlapping time window.
     *
     * @param  array<int, array{scheduled_date: ?string, start_time: ?string, end_time: ?string, venue: ?string}>  $overrides
     * @param  Collection<int, GameMatch>|null  $preloadedMatches
     */
    public function findVenueConflict(
        Tournament $tournament,
        int $matchNumber,
        ?string $date,
        ?string $startTime,
        ?string $endTime,
        ?string $venue,
        array $overrides = [],
        ?Collection $preloadedMatches = null
    ): ?int {
        $venueNorm = mb_strtolower(trim((string) $venue));

        if (! $date || ! $startTime || ! $endTime || $venueNorm === '') {
            return null;
        }

        $begin = strtotime($date.' '.$startTime);
        $finish = strtotime($date.' '.$endTime);

        if ($begin === false || $finish === false) {
            return null;
        }

        $matches = $preloadedMatches ?? $tournament->matches()->get();

        foreach ($matches as $other) {
            if ($other->match_number === $matchNumber) {
                continue;
            }

            $ov = $overrides[$other->match_number] ?? null;
            $otherDate = $ov ? $ov['scheduled_date'] : $other->scheduled_date?->format('Y-m-d');
            $otherStart = $ov ? $ov['start_time'] : $other->start_time;
            $otherEnd = $ov ? $ov['end_time'] : $other->end_time;
            $otherVenue = mb_strtolower(trim((string) ($ov ? $ov['venue'] : $other->venue)));

            if ($otherVenue !== $venueNorm || $otherDate !== $date || ! $otherStart || ! $otherEnd) {
                continue;
            }

            $oBegin = strtotime($otherDate.' '.$otherStart);
            $oFinish = strtotime($otherDate.' '.$otherEnd);

            if ($oBegin !== false && $oFinish !== false && $begin < $oFinish && $finish > $oBegin) {
                return $other->match_number;
            }
        }

        return null;
    }

    /**
     * Save schedule for a single match with full conflict, transaction, and lock guards.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveSingle(GameMatch $match, array $data, ?User $actor = null): GameMatch
    {
        return DB::transaction(function () use ($match, $data, $actor) {
            // Serialize scheduling writes per tournament to eliminate venue conflict race conditions.
            $tournament = Tournament::whereKey($match->tournament_id)->lockForUpdate()->firstOrFail();
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();

            if ($locked->started_at || $locked->is_approved || $locked->is_locked) {
                throw ValidationException::withMessages([
                    'schedule' => 'Laga yang sudah dimulai, disahkan, atau dikunci tidak dapat diubah jadwalnya.',
                ]);
            }

            $date = $data['scheduled_date'] ?: null;
            $start = $data['start_time'] ?: null;
            $end = $data['end_time'] ?: null;
            $venue = trim((string) ($data['venue'] ?? '')) ?: null;
            $zone = $data['timezone'] ?: 'Asia/Jakarta';
            $requestedStatus = $data['status'] ?? null;

            if (($date && ! $start) || (! $date && $start) || (($date || $start) && ! $end)) {
                throw ValidationException::withMessages([
                    'schedule' => 'Lengkapi tanggal, jam mulai, dan jam selesai.',
                ]);
            }

            if ($date && strtotime($date.' '.$end) <= strtotime($date.' '.$start)) {
                throw ValidationException::withMessages([
                    'end_time' => 'Jam selesai harus setelah jam mulai pada tanggal yang sama.',
                ]);
            }

            $allMatches = $tournament->matches()->get();
            $conflict = $this->findVenueConflict($tournament, $locked->match_number, $date, $start, $end, $venue, [], $allMatches);
            if ($conflict !== null) {
                throw ValidationException::withMessages([
                    'venue' => "Bentrok dengan Match #{$conflict} di venue yang sama.",
                ]);
            }

            $status = match ($requestedStatus) {
                MatchStatus::UNSCHEDULED->value => MatchStatus::UNSCHEDULED,
                MatchStatus::POSTPONED->value => MatchStatus::POSTPONED,
                default => $date ? MatchStatus::SCHEDULED : MatchStatus::UNSCHEDULED,
            };

            $locked->update([
                'scheduled_date' => $date,
                'start_time' => $start,
                'end_time' => $end,
                'venue' => $venue,
                'timezone' => $zone,
                'status' => $status,
            ]);

            $this->audit->log(
                "Mengatur jadwal Match #{$locked->match_number}",
                $actor,
                $tournament,
                $locked,
                ['date' => $date, 'start' => $start, 'end' => $end, 'venue' => $venue]
            );

            return $locked->fresh();
        });
    }

    /**
     * Bulk apply schedule to a contiguous range of matches inside a locked transaction.
     *
     * @param  array<string, mixed>  $params
     */
    public function applyBulk(Tournament $tournament, array $params, ?User $actor = null): int
    {
        $from = (int) $params['from'];
        $to = (int) $params['to'];
        $date = (string) $params['date'];
        $startTime = (string) $params['start_time'];
        $duration = (int) $params['duration'];
        $interval = (int) ($params['interval'] ?? 0);
        $breakAfter = (int) ($params['break_after'] ?? 0);
        $breakDuration = (int) ($params['break_duration'] ?? 0);
        $venue = trim((string) ($params['venue'] ?? '')) ?: null;
        $zone = (string) ($params['timezone'] ?? 'Asia/Jakarta');

        $count = DB::transaction(function () use ($tournament, $from, $to, $date, $startTime, $duration, $interval, $breakAfter, $breakDuration, $venue, $zone) {
            $lockedTournament = Tournament::whereKey($tournament->id)->lockForUpdate()->firstOrFail();
            $allMatches = $lockedTournament->matches()->orderBy('match_number')->get();

            $minNumber = (int) ($allMatches->min('match_number') ?? 0);
            $maxNumber = (int) ($allMatches->max('match_number') ?? 0);

            if ($allMatches->isEmpty() || $from < $minNumber || $to > $maxNumber || $to < $from || $duration < 1 || $interval < 0 || $breakDuration < 0) {
                throw ValidationException::withMessages([
                    'bulk' => "Periksa rentang kode match ({$minNumber}–{$maxNumber}), durasi, dan jeda.",
                ]);
            }

            $matches = $allMatches->whereBetween('match_number', [$from, $to])->keyBy('match_number');

            $cursor = Carbon::createFromFormat('Y-m-d H:i', $date.' '.$startTime, $zone);
            $planned = [];

            for ($n = $from; $n <= $to; $n++) {
                $match = $matches->get($n);
                if (! $match) {
                    continue;
                }

                if ($match->started_at || $match->is_approved || $match->is_locked) {
                    throw ValidationException::withMessages([
                        'bulk' => "Match #{$n} sudah dimulai, disahkan, atau dikunci. Proses dibatalkan.",
                    ]);
                }

                $end = $cursor->copy()->addMinutes($duration);
                if ($cursor->format('Y-m-d') !== $date || $end->format('Y-m-d') !== $date) {
                    throw ValidationException::withMessages([
                        'bulk' => "Match #{$n} melewati tengah malam. Pisahkan jadwal per hari.",
                    ]);
                }

                $planned[$n] = [
                    'scheduled_date' => $cursor->format('Y-m-d'),
                    'start_time' => $cursor->format('H:i'),
                    'end_time' => $end->format('H:i'),
                    'venue' => $venue,
                    'timezone' => $zone,
                ];

                $conflict = $this->findVenueConflict(
                    $lockedTournament,
                    $n,
                    $planned[$n]['scheduled_date'],
                    $planned[$n]['start_time'],
                    $planned[$n]['end_time'],
                    $venue,
                    $planned,
                    $allMatches
                );

                if ($conflict !== null && (! ($conflict >= $from && $conflict <= $to) || isset($planned[$conflict]))) {
                    throw ValidationException::withMessages([
                        'bulk' => "Bentrok venue antara Match #{$n} dan Match #{$conflict}. Proses dibatalkan.",
                    ]);
                }

                $stepMinutes = $duration + $interval;
                if ($breakAfter > 0 && (($n - $from + 1) % $breakAfter === 0)) {
                    $stepMinutes += $breakDuration;
                }

                $cursor->addMinutes($stepMinutes);
            }

            foreach ($planned as $n => $item) {
                $matches[$n]->update([
                    'scheduled_date' => $item['scheduled_date'],
                    'start_time' => $item['start_time'],
                    'end_time' => $item['end_time'],
                    'venue' => $item['venue'],
                    'timezone' => $item['timezone'],
                    'status' => MatchStatus::SCHEDULED,
                ]);
            }

            return count($planned);
        });

        $this->audit->log(
            "Menjadwalkan massal Match #{$from}–#{$to}",
            $actor,
            $tournament,
            $tournament,
            ['count' => $count, 'venue' => $venue, 'date' => $date]
        );

        return $count;
    }

    public function publishSchedule(Tournament $tournament, ?User $actor = null): void
    {
        $allMatches = $tournament->matches()->get();

        foreach ($allMatches as $match) {
            $conflict = $this->findVenueConflict(
                $tournament,
                $match->match_number,
                $match->scheduled_date?->format('Y-m-d'),
                $match->start_time,
                $match->end_time,
                $match->venue,
                [],
                $allMatches
            );

            if ($conflict !== null) {
                throw ValidationException::withMessages([
                    'publish' => "Selesaikan bentrok venue sebelum publikasi: Match #{$match->match_number} dan #{$conflict}.",
                ]);
            }
        }

        DB::transaction(function () use ($tournament) {
            $tournament->update(['schedule_published_at' => now()]);
            $tournament->matches()->whereNotNull('scheduled_date')->update(['public_schedule' => true]);
        });

        $this->audit->log('Memublikasikan jadwal pertandingan resmi', $actor, $tournament, $tournament);
    }
}
