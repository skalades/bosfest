<?php

namespace App\Services;

use App\Models\SupporterBoard;
use App\Models\SupporterScore;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupporterService
{
    public function __construct(
        protected AuditService $audit
    ) {}

    public function getOrCreateBoard(Tournament $tournament): SupporterBoard
    {
        return SupporterBoard::firstOrCreate(
            ['tournament_id' => $tournament->id],
            ['is_published' => false]
        );
    }

    /**
     * Save all supporter score rows and optionally toggle publication.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function saveBoard(SupporterBoard $board, array $rows, ?bool $publish = null, ?User $actor = null): SupporterBoard
    {
        if ($publish === true) {
            if (count($rows) === 0) {
                throw ValidationException::withMessages([
                    'rows' => 'Minimal satu sekolah diperlukan sebelum memublikasikan hasil Best Supporter.',
                ]);
            }

            foreach ($rows as $row) {
                if (trim((string) ($row['school_name'] ?? '')) === '') {
                    throw ValidationException::withMessages([
                        'rows' => 'Isi semua nama sekolah sebelum memublikasikan hasil Best Supporter.',
                    ]);
                }
            }
        }

        DB::transaction(function () use ($board, $rows, $publish, $actor) {
            $keepIds = [];
            $order = 1;

            foreach ($rows as $row) {
                $attendance = min(10000, max(0, (int) ($row['attendance'] ?? 0)));
                $chants = min(10000, max(0, (int) ($row['chants'] ?? 0)));
                $choreography = min(10000, max(0, (int) ($row['choreography'] ?? 0)));
                $outfit = min(10000, max(0, (int) ($row['outfit'] ?? 0)));
                $mascot = min(10000, max(0, (int) ($row['mascot'] ?? 0)));
                $sportsmanship = min(10000, max(0, (int) ($row['sportsmanship'] ?? 0)));
                $teachers = min(10000, max(0, (int) ($row['teachers'] ?? 0)));
                $total = $attendance + $chants + $choreography + $outfit + $mascot + $sportsmanship + $teachers;

                $data = [
                    'sort_order' => $order++,
                    'school_name' => trim((string) ($row['school_name'] ?? '')),
                    'attendance' => $attendance,
                    'chants' => $chants,
                    'choreography' => $choreography,
                    'outfit' => $outfit,
                    'mascot' => $mascot,
                    'sportsmanship' => $sportsmanship,
                    'teachers' => $teachers,
                    'total_score' => $total,
                ];

                if (! empty($row['id'])) {
                    $score = SupporterScore::where('supporter_board_id', $board->id)->find($row['id']);
                    if ($score) {
                        $score->update($data);
                        $keepIds[] = $score->id;

                        continue;
                    }
                }

                $created = $board->scores()->create($data);
                $keepIds[] = $created->id;
            }

            if (count($keepIds) > 0) {
                $board->scores()->whereNotIn('id', $keepIds)->delete();
            } else {
                $board->scores()->delete();
            }

            if ($publish !== null) {
                $board->update([
                    'is_published' => $publish,
                    'published_at' => $publish ? now() : null,
                    'published_by' => $publish ? $actor?->id : null,
                ]);
            }
        });

        $label = $publish === true
            ? 'Memublikasikan nilai Best Supporter'
            : ($publish === false ? 'Menarik publikasi Best Supporter' : 'Menyimpan draf nilai Best Supporter');

        $this->audit->log($label, $actor, $board->tournament, $board);

        return $board->fresh('scores');
    }

    public function resetScores(SupporterBoard $board, ?User $actor = null): void
    {
        $board->scores()->update([
            'attendance' => 0,
            'chants' => 0,
            'choreography' => 0,
            'outfit' => 0,
            'mascot' => 0,
            'sportsmanship' => 0,
            'teachers' => 0,
            'total_score' => 0,
        ]);

        $this->audit->log('Mereset seluruh nilai kategori Best Supporter', $actor, $board->tournament, $board);
    }
}
