<x-layouts.admin
    title="Panduan Operasional"
    eyebrow="ADMINISTRASI · STANDAR OPERASIONAL"
    subtitle="Alur kerja standar panitia STM CUP 2026 dari penjadwalan hingga pengesahan laporan resmi."
>
    <x-slot:headerActions>
        <a href="{{ route('admin.schedule') }}" class="inline-flex items-center gap-2 rounded-xl bg-[var(--blue)] text-white px-4 py-2 text-xs font-extrabold hover:opacity-95 shadow-xs">
            <span>Mulai dari Jadwal</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
        </a>
    </x-slot:headerActions>

    @php
        $steps = [
            ['01', 'Jadwal & Venue', 'Buka menu Jadwal & Pertandingan, atur jadwal satuan atau massal (bulk), lalu klik Buka → pada laga yang akan dimainkan.'],
            ['02', 'Verifikasi DSP', 'Di halaman Live Match, pastikan catatan Daftar Susunan Pemain (DSP) telah diisi dan disimpan sebelum kick-off.'],
            ['03', 'Kick-Off & Timer', 'Pilih fokus Home atau Away, lalu tekan Mulai saat kick-off. DSP terkunci otomatis dan timer server mulai berjalan.'],
            ['04', 'Catat Kejadian', 'Pilih pemain lalu catat Gol, Kartu Kuning, Kartu Merah, atau Pergantian. Akumulasi sanksi kartu lintas laga terdeteksi otomatis.'],
            ['05', 'Akhiri Laga', 'Setelah waktu pertandingan selesai (termasuk Extra Time / Penalti bila seri), tekan tombol Selesai.'],
            ['06', 'Pengesahan Hasil', 'Match Commissioner memeriksa skor akhir, menekan Sahkan Hasil agar pemenang maju otomatis di Bracket, lalu Kunci Laporan.'],
            ['07', 'Cetak & Arsip PDF', 'Buka menu Laporan A4 & PDF untuk mencetak dokumen resmi A4 Landscape atau mengunduh arsip PDF pertandingan.'],
        ];
    @endphp

    <div class="grid grid-cols-1 xl:grid-cols-[1.6fr_1fr] gap-6">
        <x-ui.card title="Alur Pencatatan & Pengesahan Pertandingan" subtitle="7 langkah operasional berurutan untuk menjaga integritas skor dan bracket." icon="book-open" divided>
            <div class="space-y-3">
                @foreach ($steps as [$num, $heading, $desc])
                    <div class="flex items-start gap-3.5 rounded-xl border border-[#e6ecf5] bg-[#fafcff] p-3.5">
                        <span class="w-8 h-8 rounded-lg bg-[#101d3b] text-white grid place-items-center text-xs font-extrabold tabular-nums shrink-0">
                            {{ $num }}
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-[13px] font-extrabold text-[#101d3b]">{{ $heading }}</h3>
                            <p class="text-xs text-[#475569] mt-0.5 leading-relaxed">{{ $desc }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <div class="space-y-6">
            <x-ui.card title="Referensi Status Laga" icon="tag" divided>
                <div class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between gap-2 py-1.5 border-b border-[#edf1f7]">
                        <x-ui.badge variant="info">Terjadwal</x-ui.badge>
                        <span class="text-[#475569] text-right">Belum dimulai</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 py-1.5 border-b border-[#edf1f7]">
                        <x-ui.badge variant="danger" dot>Live</x-ui.badge>
                        <span class="text-[#475569] text-right">Sedang berlangsung</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 py-1.5 border-b border-[#edf1f7]">
                        <x-ui.badge variant="warning">Jeda</x-ui.badge>
                        <span class="text-[#475569] text-right">Dihentikan sementara</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 py-1.5 border-b border-[#edf1f7]">
                        <x-ui.badge variant="neutral">Selesai</x-ui.badge>
                        <span class="text-[#475569] text-right">Menunggu pengesahan</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 py-1.5">
                        <x-ui.badge variant="success" dot>Disahkan</x-ui.badge>
                        <span class="text-[#475569] text-right">Resmi &amp; tampil publik</span>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Matriks Peran RBAC" icon="shield-check" divided>
                <div class="space-y-2.5 text-xs">
                    <div class="p-3 rounded-xl bg-[#fafcff] border border-[#e6ecf5]">
                        <div class="font-extrabold text-[#101d3b]">Super Admin</div>
                        <p class="text-[#64748b] mt-0.5">Akses penuh seluruh modul, manajemen akun, pengaturan turnamen, audit log &amp; backup.</p>
                    </div>
                    <div class="p-3 rounded-xl bg-[#fafcff] border border-[#e6ecf5]">
                        <div class="font-extrabold text-[#101d3b]">Admin</div>
                        <p class="text-[#64748b] mt-0.5">Jadwal, 36 tim &amp; DSP, publikasi, Best Supporter, booking tiket, berita &amp; galeri.</p>
                    </div>
                    <div class="p-3 rounded-xl bg-[#fafcff] border border-[#e6ecf5]">
                        <div class="font-extrabold text-[#101d3b]">Match Commissioner</div>
                        <p class="text-[#64748b] mt-0.5">Koreksi skor, pengesahan hasil resmi, kunci laporan A4 &amp; statistik.</p>
                    </div>
                    <div class="p-3 rounded-xl bg-[#fafcff] border border-[#e6ecf5]">
                        <div class="font-extrabold text-[#101d3b]">Operator Live Match</div>
                        <p class="text-[#64748b] mt-0.5">Kontrol timer lapangan, pencatatan gol, kartu &amp; pergantian pada laga ditugaskan.</p>
                    </div>
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.admin>
