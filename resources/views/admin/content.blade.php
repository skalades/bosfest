<x-layouts.admin
    title="Berita & Galeri"
    eyebrow="DATA & LAYANAN · PUBLIKASI KONTEN"
    subtitle="Kelola pengumuman internal/publik dan dokumentasi foto turnamen STM CUP 2026."
>
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {{-- News & Announcements --}}
        <x-ui.card title="Berita & Pengumuman" subtitle="Publikasikan info teknis pertandingan atau pengumuman resmi panitia." icon="newspaper" divided>
            <form method="POST" action="{{ route('admin.content.news.store') }}" class="space-y-3.5 pb-5 mb-5 border-b border-[#edf1f7]">
                @csrf
                <div>
                    <label class="adm-label">Judul Pengumuman</label>
                    <input type="text" name="title" placeholder="Contoh: Perubahan Jadwal Babak 16 Besar" required class="adm-input font-semibold">
                </div>
                <div>
                    <label class="adm-label">Isi Pengumuman</label>
                    <textarea name="body" rows="3" placeholder="Tulis detail informasi resmi..." required class="adm-textarea"></textarea>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#334155] cursor-pointer select-none">
                        <input type="checkbox" name="is_public" value="1" checked class="w-4 h-4 rounded border-[#cbd5e1] text-[#101d3b] cursor-pointer">
                        <span>Tampilkan juga di Portal Publik</span>
                    </label>
                    <x-ui.button type="submit" variant="navy">
                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                        <span>Terbitkan</span>
                    </x-ui.button>
                </div>
            </form>

            <div class="space-y-3">
                @forelse ($news as $n)
                    <article class="rounded-xl border border-[#e6ecf5] bg-[#fafcff] p-4">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-extrabold text-sm text-[#101d3b] leading-snug">{{ $n->title }}</h3>
                            <form method="POST" action="{{ route('admin.content.news.destroy', $n) }}" onsubmit="return confirm('Hapus berita ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg px-2 py-1 text-[11px] font-bold text-[#be2c38] hover:bg-[#fff1f2] transition-colors cursor-pointer">Hapus</button>
                            </form>
                        </div>
                        <p class="text-xs text-[#475569] mt-1.5 whitespace-pre-line leading-relaxed">{{ $n->body }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] text-[#64748b] tabular-nums">
                            <span>{{ $n->created_at->format('d M Y · H:i') }}</span>
                            <x-ui.badge :variant="$n->is_public ? 'success' : 'neutral'" dot>{{ $n->is_public ? 'Publik' : 'Internal' }}</x-ui.badge>
                        </div>
                    </article>
                @empty
                    <p class="text-xs text-[#64748b] py-4 text-center">Belum ada pengumuman diterbitkan.</p>
                @endforelse
            </div>
        </x-ui.card>

        {{-- Photo Gallery --}}
        <x-ui.card title="Galeri Foto Turnamen" subtitle="Unggah dokumentasi pertandingan (PNG/JPG/WEBP maks 4MB) atau tautan HTTPS." icon="images" divided>
            <form method="POST" action="{{ route('admin.content.gallery.store') }}" enctype="multipart/form-data" class="space-y-3.5 pb-5 mb-5 border-b border-[#edf1f7]">
                @csrf
                <div>
                    <label class="adm-label">Keterangan Foto</label>
                    <input type="text" name="title" placeholder="Contoh: Kick-off Laga Pembuka #109" required class="adm-input font-semibold">
                </div>
                <div>
                    <label class="adm-label">Upload File Foto (PNG/JPG/WEBP, maks 4MB)</label>
                    <input type="file" name="photo_file" accept="image/png,image/jpeg,image/webp"
                           class="adm-input text-xs py-2 file:mr-2.5 file:rounded-lg file:border-0 file:bg-[#edf2ff] file:px-2.5 file:py-1 file:text-xs file:font-bold file:text-[#284ec7]">
                </div>
                <div>
                    <label class="adm-label">Atau URL Foto HTTPS</label>
                    <input type="url" name="photo_url" placeholder="https://..." class="adm-input">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#334155] cursor-pointer select-none">
                        <input type="checkbox" name="is_public" value="1" checked class="w-4 h-4 rounded border-[#cbd5e1] text-[#101d3b] cursor-pointer">
                        <span>Tampilkan di Galeri Portal Publik</span>
                    </label>
                    <x-ui.button type="submit" variant="navy">
                        <i data-lucide="image-plus" class="w-3.5 h-3.5"></i>
                        <span>Tambah Foto</span>
                    </x-ui.button>
                </div>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                @forelse ($photos as $p)
                    <div class="group rounded-xl border border-[#e4e9f2] overflow-hidden bg-white shadow-2xs">
                        <div class="relative aspect-[16/10] bg-[#eef2f8] overflow-hidden">
                            <img src="{{ $p->imageUrl() }}" alt="{{ $p->title }}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                            <span class="absolute top-2 left-2">
                                <x-ui.badge :variant="$p->is_public ? 'success' : 'neutral'">{{ $p->is_public ? 'Publik' : 'Internal' }}</x-ui.badge>
                            </span>
                        </div>
                        <div class="p-3 flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-[#101d3b] truncate">{{ $p->title }}</span>
                            <form method="POST" action="{{ route('admin.content.gallery.destroy', $p) }}" onsubmit="return confirm('Hapus foto ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg px-2 py-1 text-[11px] font-bold text-[#be2c38] hover:bg-[#fff1f2] transition-colors cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="sm:col-span-2 text-xs text-[#64748b] py-4 text-center">Belum ada foto di galeri.</p>
                @endforelse
            </div>
        </x-ui.card>
    </div>
</x-layouts.admin>
