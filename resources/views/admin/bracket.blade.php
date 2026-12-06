<x-layouts.admin
    title="Bracket Knockout 36 Besar"
    eyebrow="PERTANDINGAN · BAGAN RESMI"
    subtitle="Bagan 36 posisi mengikuti alur knockout resmi STM CUP 2026. Klik kartu laga untuk membuka konsol Live Match."
>
    <x-slot:headerActions>
        <a href="{{ route('public.bracket') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-xl border border-[#dce3ef] bg-white px-3.5 py-2 text-xs font-bold text-[#1e2e4f] hover:bg-[#f6f8fc]">
            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
            <span>Pratinjau Publik</span>
        </a>
    </x-slot:headerActions>

    <x-ui.alert class="mb-5">
        Pemenang setiap laga melaju otomatis ke slot babak berikutnya setelah hasil disahkan oleh Match Commissioner atau melalui penetapan pemenang resmi.
    </x-ui.alert>

    @include('partials.bracket-board', ['board' => $board, 'isAdmin' => true])
</x-layouts.admin>
