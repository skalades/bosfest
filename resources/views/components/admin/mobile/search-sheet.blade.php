@php
    $searchableModules = collect($adminNavFlat ?? [])->map(fn (array $item) => [
        'label' => $item['label'],
        'group' => $item['group_label'],
        'icon' => $item['icon'],
        'url' => $item['url'],
        'keywords' => mb_strtolower($item['label'].' '.$item['group_label'].' '.($item['keywords'] ?? '')),
    ])->values();
@endphp

{{-- Backdrop --}}
<div
    x-show="mobileSearchOpen"
    x-transition.opacity.duration.180ms
    @click="mobileSearchOpen = false"
    style="display: none;"
    class="no-print lg:hidden fixed inset-0 z-40 bg-[#091226]/60 backdrop-blur-[2px]"
    aria-hidden="true"
></div>

{{-- Mobile Quick Search & Module Jump Sheet --}}
<section
    x-show="mobileSearchOpen"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="-translate-y-4 opacity-0"
    x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="translate-y-0 opacity-100"
    x-transition:leave-end="-translate-y-4 opacity-0"
    style="display: none;"
    x-data="{
        q: '',
        modules: @js($searchableModules),
        get filteredModules() {
            const term = this.q.trim().toLowerCase();
            if (!term) return this.modules.slice(0, 6);
            return this.modules.filter(m => m.keywords.includes(term));
        }
    }"
    x-effect="if (mobileSearchOpen) { $nextTick(() => $refs.mobileSearchInput?.focus()); }"
    role="dialog"
    aria-modal="true"
    aria-label="Pencarian cepat panel management"
    class="no-print lg:hidden fixed inset-x-3 top-[calc(var(--adm-safe-top)+12px)] z-50 rounded-3xl bg-white border border-[#dce3ef] shadow-[0_22px_50px_-14px_rgba(9,18,38,0.38)] overflow-hidden"
>
    {{-- Search Input Form (Submits to Schedule Search) --}}
    <form action="{{ route('admin.schedule') }}" method="GET" class="p-3 border-b border-[#edf1f7] flex items-center gap-2">
        <div class="relative flex-1">
            <i data-lucide="search" class="w-4 h-4 text-[#94a3b8] pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2"></i>
            <input
                type="search"
                name="q"
                x-ref="mobileSearchInput"
                x-model="q"
                placeholder="Cari laga (#109), tim, atau modul..."
                class="w-full rounded-2xl border border-[#dce3ef] bg-[#f8fafd] pl-10 pr-3 py-2.5 text-[15px] font-semibold text-[#101d3b] placeholder:text-[#94a3b8] focus:bg-white focus:border-[#101d3b] focus:outline-none"
            >
        </div>
        <button
            type="button"
            @click="mobileSearchOpen = false"
            class="px-3 py-2 rounded-xl text-xs font-extrabold text-[#64748b] hover:text-[#101d3b] cursor-pointer shrink-0"
        >
            Batal
        </button>
    </form>

    {{-- Instant Results --}}
    <div class="max-h-[60dvh] overflow-y-auto p-3 space-y-3">
        {{-- Direct Schedule Query Action --}}
        <template x-if="q.trim().length > 0">
            <a
                :href="'{{ route('admin.schedule') }}?q=' + encodeURIComponent(q.trim())"
                class="flex items-center justify-between gap-3 rounded-2xl bg-[#edf2ff] border border-[#d6e2ff] px-3.5 py-3 text-xs font-extrabold text-[#284ec7]"
            >
                <span class="flex items-center gap-2.5 min-w-0">
                    <i data-lucide="calendar-search" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate">Cari pertandingan "<span x-text="q.trim()"></span>" di Jadwal</span>
                </span>
                <i data-lucide="arrow-right" class="w-4 h-4 shrink-0"></i>
            </a>
        </template>

        {{-- Filtered Modules --}}
        <div>
            <div class="px-1.5 mb-2 text-[10px] font-extrabold uppercase tracking-[0.14em] text-[#94a3b8]">
                <span x-text="q.trim() ? 'Modul yang Cocok' : 'Pintasan Modul Cepat'"></span>
            </div>
            <div class="divide-y divide-[#f1f5f9] rounded-2xl border border-[#edf1f7] overflow-hidden">
                <template x-for="mod in filteredModules" :key="mod.url">
                    <a
                        :href="mod.url"
                        @click="mobileSearchOpen = false"
                        class="flex items-center justify-between gap-3 px-3.5 py-3 bg-white active:bg-[#f4f7fc] transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-[#101d3b] truncate" x-text="mod.label"></div>
                            <div class="text-[10.5px] font-semibold text-[#64748b]" x-text="mod.group"></div>
                        </div>
                        <i data-lucide="chevron-right" class="w-4 h-4 text-[#94a3b8] shrink-0"></i>
                    </a>
                </template>
                <template x-if="filteredModules.length === 0">
                    <div class="px-4 py-4 text-xs text-[#64748b] text-center">
                        Tidak ada modul cocok. Tekan Enter untuk mencari di Jadwal &amp; Pertandingan.
                    </div>
                </template>
            </div>
        </div>
    </div>
</section>
