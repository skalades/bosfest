<x-layouts.admin
    title="Pengaturan Kompetisi"
    eyebrow="SUPER ADMIN · KONFIGURASI SISTEM"
    subtitle="Konfigurasi identitas visual kompetisi, aturan durasi, adu penalti, sanksi kartu, dan rekening pembayaran tiket."
>
    @if ($tournament)
        <div
            x-data="{
                name: @js(old('name', $tournament->name)),
                subtitle: @js(old('subtitle', $tournament->subtitle ?? '')),
                color: @js(old('primary_color', $tournament->primary_color ?? '#315de8')),
                font: @js(old('theme_font', $tournament->safeThemeFont())),
                paymentInfo: @js(old('payment_account_info', $tournament->payment_account_info ?? '')),
            }"
            class="space-y-6"
        >
            {{-- Live Branding Preview Banner --}}
            <section class="relative overflow-hidden rounded-2xl bg-[#0e1a35] text-white p-5 sm:p-6 border border-[#1d2f58]">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-4 min-w-0">
                        @if ($tournament->logoUrl())
                            <img src="{{ $tournament->logoUrl() }}" alt="Logo aktif" class="w-14 h-14 rounded-2xl object-contain bg-white/10 p-1.5 ring-1 ring-white/15 shrink-0">
                        @else
                            <div class="w-14 h-14 rounded-2xl grid place-items-center text-xl font-extrabold text-white shrink-0 shadow-sm transition-colors" :style="'background-color:' + color">
                                B
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 text-[10.5px] font-extrabold uppercase tracking-[0.15em] text-[#8da2c9]">
                                <span>PRATINJAU IDENTITAS AKTIF</span>
                                <span class="w-2.5 h-2.5 rounded-full inline-block ring-2 ring-white/30" :style="'background-color:' + color"></span>
                            </div>
                            <h2 class="text-xl font-extrabold tracking-tight text-white truncate mt-0.5" x-text="name || 'Nama Kompetisi'">{{ $tournament->name }}</h2>
                            <p class="text-xs text-[#a9badb] truncate mt-0.5" x-text="subtitle || 'Subjudul / Penyelenggara kompetisi'">{{ $tournament->subtitle }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 text-xs">
                        <span class="rounded-xl bg-white/10 border border-white/12 px-3 py-1.5 font-bold text-[#dbe6fb]" x-text="'Font: ' + font"></span>
                        <span class="rounded-xl bg-white/10 border border-white/12 px-3 py-1.5 font-mono font-bold text-[#dbe6fb]" x-text="color.toUpperCase()"></span>
                    </div>
                </div>
            </section>

            <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Section 1: Identitas & Branding --}}
                <x-ui.card title="Identitas & Branding" subtitle="Tampil pada header panel panitia, Portal Publik, dan kop dokumen laporan A4." icon="palette" divided>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="adm-label">Nama Kompetisi</label>
                            <input type="text" name="name" x-model="name" required class="adm-input font-semibold">
                        </div>
                        <div>
                            <label class="adm-label">Subjudul / Penyelenggara</label>
                            <input type="text" name="subtitle" x-model="subtitle" class="adm-input">
                        </div>
                        <div>
                            <label class="adm-label">Tema / Tipografi Font</label>
                            <select name="theme_font" x-model="font" required class="adm-select font-semibold">
                                @foreach (array_keys(\App\Models\Tournament::ALLOWED_FONTS) as $fontOption)
                                    <option value="{{ $fontOption }}" @selected(old('theme_font', $tournament->safeThemeFont()) === $fontOption)>{{ $fontOption }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="adm-label">Warna Utama (Accent)</label>
                            <div class="flex items-center gap-2">
                                <input type="color" name="primary_color" x-model="color" class="h-[38px] w-14 rounded-xl border border-[#d7e0ec] bg-white p-1 cursor-pointer shrink-0">
                                <input type="text" :value="color.toUpperCase()" readonly class="adm-input font-mono font-bold text-xs uppercase bg-[#f8fafd]">
                            </div>
                            <div class="flex items-center gap-1.5 mt-2">
                                @foreach (['#315de8', '#0f766e', '#dc2626', '#1d4ed8', '#7c3aed', '#ea580c'] as $preset)
                                    <button type="button" @click="color = '{{ $preset }}'" class="w-5 h-5 rounded-full border border-black/15 transition-transform hover:scale-110 cursor-pointer" style="background-color: {{ $preset }}" title="{{ $preset }}"></button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="adm-label">Upload Logo Kompetisi</label>
                            <input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp" class="adm-input text-xs py-2 file:mr-2.5 file:rounded-lg file:border-0 file:bg-[#edf2ff] file:px-2.5 file:py-1 file:text-xs file:font-bold file:text-[#284ec7]">
                            @if ($tournament->logoUrl())
                                <div class="mt-2 flex items-center gap-2 text-[11px] text-[#147a5a] font-semibold">
                                    <img src="{{ $tournament->logoUrl() }}" alt="Logo aktif" class="w-5 h-5 rounded object-contain border border-[#dce3ef] bg-white">
                                    <span>Logo aktif terpasang</span>
                                </div>
                            @endif
                        </div>

                        <div>
                            <label class="adm-label">Atau URL Logo HTTPS</label>
                            <input type="url" name="logo_url" value="{{ old('logo_url', str_starts_with((string)$tournament->logo_path, 'https://') ? $tournament->logo_path : '') }}" placeholder="https://..." class="adm-input">
                        </div>
                    </div>
                </x-ui.card>

                {{-- Section 2 & 3 Side-by-Side --}}
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                    <x-ui.card title="Durasi Pertandingan & Adu Penalti" subtitle="Acuan resmi timer Live Match dan format adu penalti knockout." icon="timer" divided>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                            <div>
                                <label class="adm-label">Durasi Babak (menit)</label>
                                <input type="number" name="half_duration" min="1" value="{{ old('half_duration', $tournament->half_duration) }}" required class="adm-input font-bold tabular-nums">
                            </div>
                            <div>
                                <label class="adm-label">Istirahat (menit)</label>
                                <input type="number" name="break_duration" min="0" value="{{ old('break_duration', $tournament->break_duration) }}" required class="adm-input font-bold tabular-nums">
                            </div>
                            <div>
                                <label class="adm-label">Extra Time / Babak</label>
                                <input type="number" name="extra_duration" min="0" value="{{ old('extra_duration', $tournament->extra_duration) }}" required class="adm-input font-bold tabular-nums">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-[#edf1f7]">
                            <div>
                                <label class="adm-label">Penendang Penalti Awal</label>
                                <input type="number" name="penalty_kickers" min="1" value="{{ old('penalty_kickers', $tournament->penalty_kickers) }}" required class="adm-input font-bold tabular-nums">
                            </div>
                            <div>
                                <label class="adm-label">Penendang Tambahan (Sudden Death)</label>
                                <input type="number" name="extra_kickers" min="0" value="{{ old('extra_kickers', $tournament->extra_kickers) }}" required class="adm-input font-bold tabular-nums">
                            </div>
                        </div>
                    </x-ui.card>

                    <x-ui.card title="Disiplin Kartu & Tampilan Operasional" subtitle="Deteksi otomatis sanksi akumulasi lintas pertandingan di Live Match." icon="shield-alert" divided>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="adm-label">Akumulasi Kartu Kuning Sanksi</label>
                                <input type="number" name="yellow_card_limit" min="1" value="{{ old('yellow_card_limit', $tournament->yellow_card_limit) }}" required class="adm-input font-bold tabular-nums">
                            </div>
                            <div>
                                <label class="adm-label">Sanksi Kartu Merah (laga)</label>
                                <input type="number" name="red_card_suspension" min="1" value="{{ old('red_card_suspension', $tournament->red_card_suspension) }}" required class="adm-input font-bold tabular-nums">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-[#edf1f7]">
                            <div>
                                <label class="adm-label">Foto Pemain &amp; DSP</label>
                                <select name="show_photos" class="adm-select font-semibold">
                                    <option value="1" @selected($tournament->show_photos)>Tampilkan</option>
                                    <option value="0" @selected(!$tournament->show_photos)>Sembunyikan</option>
                                </select>
                            </div>
                            <div>
                                <label class="adm-label">Live Timer Pertandingan</label>
                                <select name="show_timer" class="adm-select font-semibold">
                                    <option value="1" @selected($tournament->show_timer)>Tampilkan</option>
                                    <option value="0" @selected(!$tournament->show_timer)>Sembunyikan</option>
                                </select>
                            </div>
                        </div>
                    </x-ui.card>
                </div>

                {{-- Section 4: Payment Account Info --}}
                <x-ui.card title="Instruksi Pembayaran Tiket Publik" subtitle="Informasi rekening bank atau e-wallet resmi yang tampil di halaman Booking Tiket penonton." icon="landmark" divided>
                    <div class="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr] gap-4 items-start">
                        <div>
                            <label class="adm-label">Instruksi Rekening / E-Wallet Panitia</label>
                            <input type="text" name="payment_account_info" x-model="paymentInfo" placeholder="Contoh: BCA 1234567890 a.n. Panitia STM CUP 2026 · DANA 0812..." class="adm-input">
                        </div>
                        <div class="rounded-xl border border-[#e4e9f2] bg-[#f8fafd] p-3.5">
                            <div class="text-[10.5px] font-extrabold uppercase tracking-wider text-[#64748b]">Pratinjau di Portal Tiket</div>
                            <p class="text-xs font-semibold text-[#101d3b] mt-1 leading-relaxed" x-text="paymentInfo || 'Belum diatur. Penonton belum melihat nomor rekening panitia.'"></p>
                        </div>
                    </div>
                </x-ui.card>

                {{-- Sticky Footer Save Bar (Auto-clears Mobile Bottom Tab Bar) --}}
                <div class="adm-mobile-sticky-bar sticky z-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white/95 backdrop-blur-md border border-[#d6e0ef] px-4 sm:px-5 py-3 sm:py-3.5 shadow-[0_12px_30px_-14px_rgba(16,29,59,0.22)]">
                    <div class="hidden sm:block text-xs text-[#475569]">
                        Perubahan akan membersihkan cache turnamen dan langsung berlaku di seluruh panel &amp; Portal Publik.
                    </div>
                    <x-ui.button type="submit" variant="navy" size="lg" class="w-full sm:w-auto">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Simpan Pengaturan</span>
                    </x-ui.button>
                </div>
            </form>
        </div>
    @endif
</x-layouts.admin>
