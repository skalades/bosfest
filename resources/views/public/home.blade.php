<x-layouts.public title="Live & Beranda">
    {{-- Full-bleed Interactive 3D Futsal Arena Hero + Kinetic School Ticker --}}
    <x-slot:hero>
        <x-landing.hero
            :tournament="$tournament"
            :featured-match="$featuredMatch"
            :upcoming="$upcoming"
            :stats="$stats"
        />
        <x-landing.team-marquee :teams="$teams" />
    </x-slot:hero>

    <div class="space-y-12 sm:space-y-16">
        {{-- Realtime Live Scoreboard & Verified Results --}}
        <livewire:public-portal.live-scoreboard />

        {{-- Interactive Knockout 36 Timeline & Podium --}}
        <x-landing.road-to-final
            :phase-progress="$phaseProgress"
            :podium="$podium"
        />

        {{-- Asymmetric Editorial Portal Bento Grid --}}
        <x-landing.feature-bento :gallery-photos="$galleryPhotos" />

        {{-- Broadcast Schedule Ledger & Press Dispatch --}}
        <x-landing.upcoming-section
            :upcoming="$upcoming"
            :latest-news="$latestNews"
        />

        {{-- Closing Matchday Pass CTA Banner --}}
        <x-landing.cta-banner :tournament="$tournament" />
    </div>
</x-layouts.public>
