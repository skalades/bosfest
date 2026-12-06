<x-layouts.admin
    title="Laporan Pertandingan"
    eyebrow="DATA & LAYANAN · DOKUMEN RESMI"
    subtitle="Pratinjau dokumen resmi A4 Landscape, cetak langsung, atau unduh arsip PDF."
>
    @if ($report)
        <div x-data="{ scale: window.innerWidth < 640 ? 0.36 : 1 }" class="space-y-4">
            <div class="no-print bg-white border border-[#e4e9f2] rounded-2xl p-4 sm:p-5 shadow-[0_1px_3px_rgba(16,29,59,0.04)] flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-wrap items-end gap-3 sm:gap-4 w-full sm:w-auto">
                    <form method="GET" action="{{ route('admin.report') }}" class="w-full sm:w-auto">
                        <label class="adm-label">Pilih Pertandingan</label>
                        <select name="match" onchange="this.form.submit()" class="adm-select font-bold w-full sm:min-w-[260px]">
                            @foreach ($matches as $m)
                                <option value="{{ $m->match_number }}" @selected($m->match_number === $report['match']->match_number)>
                                    #{{ $m->match_number }} · {{ $m->phase->label() }} ({{ $m->teamDisplayName('home') }} vs {{ $m->teamDisplayName('away') }})
                                </option>
                            @endforeach
                        </select>
                    </form>

                    <div class="w-full sm:w-auto">
                        <label class="adm-label">Skala Pratinjau</label>
                        <div class="adm-segmented w-full sm:w-auto">
                            @foreach ([0.36 => 'Fit HP', 0.65 => '65%', 0.8 => '80%', 1 => '100%'] as $val => $lbl)
                                <button type="button" @click="scale = {{ $val }}" :class="scale === {{ $val }} ? 'is-active' : ''" class="adm-segmented-btn tabular-nums">
                                    {{ $lbl }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
                    <x-ui.button variant="navy" onclick="window.print()" class="col-span-2 sm:col-span-1 w-full sm:w-auto">
                        <i data-lucide="printer" class="w-4 h-4"></i>
                        <span>Cetak A4 Landscape</span>
                    </x-ui.button>
                    <a href="{{ route('admin.report.pdf', $report['match']) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-[10px] bg-[#edf2ff] border border-[#d6e2ff] text-[#284ec7] px-3.5 py-2 text-[13px] font-bold hover:bg-[#e1eaff] transition-colors min-h-[42px] sm:min-h-[38px]">
                        <i data-lucide="file-down" class="w-4 h-4"></i>
                        <span>Unduh PDF</span>
                    </a>
                    <x-ui.button variant="light" class="min-h-[42px] sm:min-h-[38px]"
                                 @click="navigator.clipboard.writeText($refs.plainSummary.value); $dispatch('toast', {message: 'Ringkasan pertandingan disalin.'})">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                        <span>Salin</span>
                    </x-ui.button>
                </div>
            </div>

            <textarea x-ref="plainSummary" class="hidden">{{ $report['plain_summary'] }}</textarea>

            <div class="report-frame overflow-x-auto bg-[#e8edf7] border border-[#d6e0ef] rounded-2xl p-5">
                <article class="report-paper" :style="'zoom: ' + scale">
                    @include('partials.report-paper', ['report' => $report])
                </article>
            </div>
        </div>
    @else
        <x-ui.alert>Belum ada data pertandingan tersedia.</x-ui.alert>
    @endif
</x-layouts.admin>
