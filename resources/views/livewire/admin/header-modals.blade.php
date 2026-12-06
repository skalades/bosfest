<div>
    {{-- Modal: Tetapkan Pemenang (Override Admin / Manual Operator) --}}
    @if ($showWinnerModal)
        <div class="fixed inset-0 z-50 bg-[#091226]/70 backdrop-blur-[2px] flex items-end sm:items-center justify-center p-0 sm:p-4 overflow-y-auto"
             wire:keydown.escape.window="closeModals">
            <div class="adm-sheet-panel sm:pb-0 bg-white rounded-t-[26px] sm:rounded-2xl border-t sm:border border-[#dce3ef] w-full max-w-lg max-h-[92dvh] sm:max-h-[90vh] overflow-y-auto shadow-2xl">
                <div class="sm:hidden pt-2.5 pb-1"><div class="adm-sheet-handle"></div></div>
                <div class="flex items-start justify-between gap-3 px-5 sm:px-6 py-4 sm:py-5 border-b border-[#edf1f7]">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#edf2ff] text-[var(--blue)] grid place-items-center shrink-0">
                            <i data-lucide="trophy" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold text-[#101d3b]">Tetapkan Pemenang</h2>
                            <p class="text-xs text-[#64748b] mt-0.5">
                                Keputusan tercatat permanen di audit log dan memperbarui bracket otomatis.
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeModals" class="w-8 h-8 rounded-lg grid place-items-center text-[#64748b] hover:text-[#101d3b] hover:bg-[#f1f5f9] cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="p-5 sm:p-6 space-y-4">
                    <div>
                        <label class="adm-label">Pertandingan</label>
                        <select wire:model.live="winnerMatchId" class="adm-select font-semibold">
                            <option value="">Pilih pertandingan</option>
                            @foreach ($allowedMatches as $m)
                                <option value="{{ $m->id }}">
                                    #{{ $m->match_number }} · {{ $m->phase->label() }} ({{ $m->teamDisplayName('home') }} vs {{ $m->teamDisplayName('away') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if ($selectedWinnerMatch)
                        <x-ui.alert variant="{{ $selectedWinnerMatch->is_approved ? 'warning' : 'info' }}">
                            @if (! $selectedWinnerMatch->home_team_id || ! $selectedWinnerMatch->away_team_id)
                                Tim belum lengkap; tetapkan pemenang setelah kedua tim tersedia.
                            @elseif ($selectedWinnerMatch->is_approved)
                                Hasil sudah disahkan ({{ $selectedWinnerMatch->home_score }}–{{ $selectedWinnerMatch->away_score }}); perubahan berikutnya tercatat sebagai koreksi/override.
                            @else
                                Skor saat ini {{ $selectedWinnerMatch->home_score }}–{{ $selectedWinnerMatch->away_score }}. Penetapan manual tetap diperbolehkan.
                            @endif
                        </x-ui.alert>
                    @endif

                    <div>
                        <label class="adm-label">Keputusan Resmi</label>
                        <select wire:model.live="winnerChoice" class="adm-select">
                            <option value="">Pilih keputusan</option>
                            <option value="home">Home · {{ $selectedWinnerMatch?->teamDisplayName('home') ?? 'Tim Home' }}</option>
                            <option value="away">Away · {{ $selectedWinnerMatch?->teamDisplayName('away') ?? 'Tim Away' }}</option>
                            <option value="penalty">Lewat Adu Penalti</option>
                            <option value="postponed">Pertandingan Ditunda</option>
                            <option value="none">Tidak Ada Pemenang</option>
                        </select>
                        @error('winnerChoice') <p class="text-xs text-[#be2c38] font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    @if ($winnerChoice === 'penalty')
                        <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-[#f8fafd] border border-[#e4e9f2]">
                            <div>
                                <label class="adm-label">Penalti Home</label>
                                <input type="number" min="0" wire:model="penHome" class="adm-input font-bold tabular-nums">
                            </div>
                            <div>
                                <label class="adm-label">Penalti Away</label>
                                <input type="number" min="0" wire:model="penAway" class="adm-input font-bold tabular-nums">
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="adm-label">Nama Pengguna Pengubah</label>
                        <input type="text" wire:model="actorName" class="adm-input">
                        @error('actorName') <p class="text-xs text-[#be2c38] font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="adm-label">Alasan Perubahan</label>
                        <textarea wire:model="reason" rows="2" placeholder="Jelaskan dasar keputusan resmi..." class="adm-textarea"></textarea>
                        @error('reason') <p class="text-xs text-[#be2c38] font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#edf1f7]">
                        <x-ui.button variant="light" wire:click="closeModals">Tutup</x-ui.button>
                        <x-ui.button variant="navy" wire:click="saveWinner" wire:loading.attr="disabled">
                            Simpan Keputusan
                        </x-ui.button>
                    </div>

                    @if ($selectedWinnerMatch)
                        <div class="pt-4 border-t border-[#edf1f7]">
                            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-[#64748b] mb-2.5">Riwayat Perubahan Laga</h3>
                            @forelse ($selectedWinnerMatch->winnerHistories as $h)
                                <div class="text-xs py-2.5 px-3 rounded-xl bg-[#f8fafd] border border-[#edf1f7] mb-2 last:mb-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-extrabold text-[#101d3b]">{{ $h->decision_label }}</span>
                                        <x-ui.badge variant="info">{{ $h->source }}</x-ui.badge>
                                    </div>
                                    <div class="text-[#64748b] mt-1">{{ $h->created_at->format('d M Y H:i') }} · {{ $h->actor_name }}</div>
                                    <div class="text-[#334155] mt-1">Alasan: {{ $h->reason }}</div>
                                </div>
                            @empty
                                <p class="text-xs text-[#64748b]">Belum ada perubahan pemenang pada laga ini.</p>
                            @endforelse
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Status Publikasi --}}
    @if ($showPublicationModal)
        <div class="fixed inset-0 z-50 bg-[#091226]/70 backdrop-blur-[2px] flex items-end sm:items-center justify-center p-0 sm:p-4 overflow-y-auto"
             wire:keydown.escape.window="closeModals">
            <div class="adm-sheet-panel sm:pb-0 bg-white rounded-t-[26px] sm:rounded-2xl border-t sm:border border-[#dce3ef] w-full max-w-md max-h-[90dvh] overflow-y-auto shadow-2xl">
                <div class="sm:hidden pt-2.5 pb-1"><div class="adm-sheet-handle"></div></div>
                <div class="flex items-start justify-between gap-3 px-5 sm:px-6 py-4 sm:py-5 border-b border-[#edf1f7]">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#edf1f9] text-[#101d3b] grid place-items-center shrink-0">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold text-[#101d3b]">Status Publikasi Portal</h2>
                            <p class="text-xs text-[#64748b] mt-0.5">Atur keterlihatan jadwal dan hasil di Portal Publik.</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeModals" class="w-8 h-8 rounded-lg grid place-items-center text-[#64748b] hover:text-[#101d3b] hover:bg-[#f1f5f9] cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="p-5 sm:p-6 space-y-4">
                    <div>
                        <label class="adm-label">Pertandingan</label>
                        <select wire:model.live="pubMatchId" class="adm-select font-semibold">
                            @foreach ($allMatches as $m)
                                <option value="{{ $m->id }}">#{{ $m->match_number }} · {{ $m->phase->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="adm-label">Jadwal Publik</label>
                            <select wire:model="publicSchedule" class="adm-select">
                                <option value="0">Sembunyikan</option>
                                <option value="1">Publikasikan</option>
                            </select>
                        </div>

                        <div>
                            <label class="adm-label">Hasil Publik</label>
                            <select wire:model="publicResult" class="adm-select">
                                <option value="0">Sembunyikan</option>
                                <option value="1">Publikasikan</option>
                            </select>
                            @error('publicResult') <p class="text-xs text-[#be2c38] font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#edf1f7]">
                        <x-ui.button variant="light" wire:click="closeModals">Tutup</x-ui.button>
                        <x-ui.button variant="navy" wire:click="savePublication" wire:loading.attr="disabled">Simpan Status</x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
