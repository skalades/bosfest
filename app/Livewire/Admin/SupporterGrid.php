<?php

namespace App\Livewire\Admin;

use App\Models\SupporterScore;
use App\Models\Tournament;
use App\Services\SupporterService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class SupporterGrid extends Component
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    public bool $isPublished = false;

    public bool $isDirty = false;

    public function mount(SupporterService $service): void
    {
        $this->loadBoard($service);
    }

    protected function loadBoard(SupporterService $service): void
    {
        $tournament = Tournament::current();
        if (! $tournament) {
            return;
        }

        $board = $service->getOrCreateBoard($tournament);
        $this->isPublished = $board->is_published;
        $this->rows = $board->scores()
            ->get()
            ->map(fn (SupporterScore $s) => [
                'id' => $s->id,
                'school_name' => $s->school_name,
                'attendance' => $s->attendance,
                'chants' => $s->chants,
                'choreography' => $s->choreography,
                'outfit' => $s->outfit,
                'mascot' => $s->mascot,
                'sportsmanship' => $s->sportsmanship,
                'teachers' => $s->teachers,
            ])
            ->values()
            ->all();

        $this->isDirty = false;
    }

    public function updatedRows(): void
    {
        $this->isDirty = true;
    }

    public function adjustScore(int $index, string $category, int $delta): void
    {
        if (! auth()->user()->can('manage_supporter')) {
            return;
        }

        if (! isset($this->rows[$index]) || ! array_key_exists($category, SupporterScore::CATEGORIES)) {
            return;
        }

        $current = (int) ($this->rows[$index][$category] ?? 0);
        $this->rows[$index][$category] = max(0, $current + $delta);
        $this->isDirty = true;
    }

    public function addRow(): void
    {
        if (! auth()->user()->can('manage_supporter')) {
            return;
        }

        if (count($this->rows) >= 100) {
            $this->dispatch('toast', message: 'Maksimal 100 baris sekolah pada papan Best Supporter.', variant: 'error');

            return;
        }

        $this->rows[] = [
            'id' => null,
            'school_name' => '',
            'attendance' => 0,
            'chants' => 0,
            'choreography' => 0,
            'outfit' => 0,
            'mascot' => 0,
            'sportsmanship' => 0,
            'teachers' => 0,
        ];
        $this->isDirty = true;
    }

    public function removeRow(int $index): void
    {
        if (! auth()->user()->can('manage_supporter') || count($this->rows) <= 1) {
            $this->dispatch('toast', message: 'Minimal satu baris diperlukan.', variant: 'error');

            return;
        }

        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
        $this->isDirty = true;
    }

    public function saveDraft(SupporterService $service): void
    {
        $this->persist($service, null);
    }

    public function togglePublish(SupporterService $service): void
    {
        $this->persist($service, ! $this->isPublished);
    }

    public function resetAllScores(SupporterService $service): void
    {
        if (! auth()->user()->can('manage_supporter')) {
            return;
        }

        $tournament = Tournament::current();
        if (! $tournament) {
            return;
        }

        $board = $service->getOrCreateBoard($tournament);
        $service->resetScores($board, auth()->user());
        $this->loadBoard($service);
        $this->dispatch('toast', message: 'Seluruh nilai kategori telah direset ke 0.');
    }

    protected function persist(SupporterService $service, ?bool $publish): void
    {
        if (! auth()->user()->can('manage_supporter')) {
            $this->dispatch('toast', message: 'Akses ditolak.', variant: 'error');

            return;
        }

        $this->validate([
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*.school_name' => ['nullable', 'string', 'max:140'],
            'rows.*.attendance' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'rows.*.chants' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'rows.*.choreography' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'rows.*.outfit' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'rows.*.mascot' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'rows.*.sportsmanship' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'rows.*.teachers' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        $tournament = Tournament::current();
        if (! $tournament) {
            return;
        }

        $board = $service->getOrCreateBoard($tournament);

        try {
            $service->saveBoard($board, $this->rows, $publish, auth()->user());
            $this->loadBoard($service);
            $this->dispatch('toast', message: $publish === true
                ? 'Hasil Best Supporter disetujui & dipublikasikan ke Portal Publik.'
                : ($publish === false ? 'Publikasi Best Supporter ditarik kembali ke draf.' : 'Draf penilaian Best Supporter tersimpan.'));
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first() ?? 'Gagal menyimpan.', variant: 'error');
        }
    }

    public function render()
    {
        $ranked = collect($this->rows)
            ->map(function (array $row, int $idx) {
                $total = (int) ($row['attendance'] ?? 0)
                    + (int) ($row['chants'] ?? 0)
                    + (int) ($row['choreography'] ?? 0)
                    + (int) ($row['outfit'] ?? 0)
                    + (int) ($row['mascot'] ?? 0)
                    + (int) ($row['sportsmanship'] ?? 0)
                    + (int) ($row['teachers'] ?? 0);

                return ['index' => $idx, 'row' => $row, 'total' => $total];
            })
            ->sortByDesc('total')
            ->values();

        return view('livewire.admin.supporter-grid', [
            'categories' => SupporterScore::CATEGORIES,
            'ranked' => $ranked,
            'topThree' => $ranked->take(3),
        ]);
    }
}
