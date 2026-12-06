<x-layouts.public title="Berita & Galeri">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card title="Berita & Pengumuman Resmi">
            <div class="divide-y divide-[#edf0f5]">
                @forelse ($news as $n)
                    <article class="py-4 first:pt-0 last:pb-0">
                        <h3 class="text-base font-extrabold text-[#192744]">{{ $n->title }}</h3>
                        <div class="text-[11px] text-[#71809a] mt-0.5 mb-2">{{ $n->created_at->translatedFormat('d F Y, H:i') }} WIB</div>
                        <p class="text-xs text-[#334155] leading-relaxed whitespace-pre-line">{{ $n->body }}</p>
                    </article>
                @empty
                    <p class="text-xs text-[#71809a]">Belum ada pengumuman resmi.</p>
                @endforelse
            </div>
        </x-ui.card>

        <x-ui.card title="Galeri Dokumentasi">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @forelse ($photos as $p)
                    <figure class="rounded-xl border border-[#e4e9f2] overflow-hidden bg-white">
                        <img src="{{ $p->imageUrl() }}" alt="{{ $p->title }}" class="w-full h-44 object-cover bg-slate-100" loading="lazy">
                        <figcaption class="p-3 text-xs font-bold text-[#192744]">{{ $p->title }}</figcaption>
                    </figure>
                @empty
                    <p class="text-xs text-[#71809a]">Belum ada foto dokumentasi yang dipublikasikan.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>
</x-layouts.public>
