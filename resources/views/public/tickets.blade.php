<x-layouts.public title="Booking Tiket Fisik">
    <div class="grid grid-cols-1 lg:grid-cols-[1.4fr_1fr] gap-6">
        <x-ui.card title="Form Booking Tiket Fisik" subtitle="Pembayaran manual ke rekening/e-wallet panitia. Tiket fisik diambil pada hari H mulai 2 jam sebelum pertandingan.">
            @if ($errors->any())
                <x-ui.alert variant="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>
            @endif

            <x-ui.alert class="mb-4">
                <strong>Instruksi Pembayaran Panitia:</strong><br>
                {{ $tournament?->payment_account_info ?: 'Hubungi loket panitia resmi di SMKN 2 Garut.' }}
            </x-ui.alert>

            <form method="POST" action="{{ route('public.tickets.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-[#65748d] mb-1">Nama Pemesan</label>
                    <input type="text" name="buyer_name" value="{{ old('buyer_name') }}" required class="w-full rounded-lg border border-[#dfe5ee] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-[#65748d] mb-1">Nomor WhatsApp / HP</label>
                    <input type="text" name="buyer_contact" value="{{ old('buyer_contact') }}" required placeholder="08xxxxxxxxxx" class="w-full rounded-lg border border-[#dfe5ee] px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-[#65748d] mb-1">Pilih Pertandingan</label>
                    <select name="match_id" required class="w-full rounded-lg border border-[#dfe5ee] px-3 py-2 text-sm">
                        @foreach ($matches as $m)
                            <option value="{{ $m->id }}">
                                #{{ $m->match_number }} · {{ $m->phase->label() }} — {{ $m->teamDisplayName('home') }} vs {{ $m->teamDisplayName('away') }}
                                {{ $m->scheduled_date ? '('.$m->scheduled_date->format('d M Y').' '.($m->start_time ?? '').')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-[#65748d] mb-1">Jumlah Tiket (maks 20)</label>
                    <input type="number" name="quantity" min="1" max="20" value="{{ old('quantity', 1) }}" required class="w-full rounded-lg border border-[#dfe5ee] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-[#65748d] mb-1">Metode Pembayaran Manual</label>
                    <select name="payment_method" class="w-full rounded-lg border border-[#dfe5ee] px-3 py-2 text-sm">
                        <option value="Transfer rekening panitia">Transfer rekening panitia</option>
                        <option value="E-wallet panitia">E-wallet panitia</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-[#65748d] mb-1">Upload Bukti Pembayaran (Opsional, PNG/JPG/WEBP maks 3MB)</label>
                    <input type="file" name="payment_proof" accept="image/png,image/jpeg,image/webp" class="w-full rounded-lg border border-[#dfe5ee] px-3 py-1.5 text-xs bg-white">
                </div>
                <div class="sm:col-span-2 pt-1">
                    <x-ui.button type="submit">Buat Booking Tiket</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Cek Status Kode Booking" subtitle="Masukkan kode BOS-... untuk memeriksa status verifikasi dan kesiapan pengambilan tiket fisik.">
            <form method="GET" action="{{ route('public.tickets') }}" class="flex gap-2 mb-4">
                <input type="text" name="code" value="{{ $code }}" placeholder="Contoh: BOS-XXXXXX-123"
                       class="flex-1 rounded-lg border border-[#dfe5ee] px-3 py-2 text-sm uppercase font-bold">
                <x-ui.button type="submit" variant="secondary">Cek</x-ui.button>
            </form>

            @if ($code !== '')
                @if ($foundBooking)
                    <div class="rounded-xl border border-[#d3e4ff] bg-[#f4f8ff] p-4 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm font-extrabold text-[var(--blue)]">{{ $foundBooking->booking_code }}</span>
                            <x-ui.badge :variant="$foundBooking->status->badgeVariant()">{{ $foundBooking->status->label() }}</x-ui.badge>
                        </div>
                        <div><strong>Pemesan:</strong> {{ $foundBooking->buyer_name }}</div>
                        <div><strong>Pertandingan:</strong> Match #{{ $foundBooking->match?->match_number }} ({{ $foundBooking->match?->teamDisplayName('home') }} vs {{ $foundBooking->match?->teamDisplayName('away') }})</div>
                        <div><strong>Jumlah:</strong> {{ $foundBooking->quantity }} tiket fisik</div>
                        <div><strong>Metode:</strong> {{ $foundBooking->payment_method }}</div>
                        <p class="text-[11px] text-[#475569] pt-2 border-t border-[#d3e4ff]">
                            Tunjukkan kode ini di loket panitia pada hari H mulai 2 jam sebelum pertandingan untuk mengambil tiket fisik.
                        </p>
                    </div>
                @else
                    <x-ui.alert variant="warning">Kode booking <strong>{{ $code }}</strong> tidak ditemukan. Periksa kembali penulisan kode Anda.</x-ui.alert>
                @endif
            @endif
        </x-ui.card>
    </div>
</x-layouts.public>
