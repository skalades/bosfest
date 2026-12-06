<x-layouts.guest title="Login Panel Panitia">
    <div data-auth-root class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
        {{-- Left Editorial Sport Panel: Clean Deep Navy + Architectural Court Lines --}}
        <aside
            data-auth-court-stage
            class="hidden lg:flex flex-col justify-between bg-[#0e1a35] text-white p-12 xl:p-16 relative overflow-hidden"
        >
            {{-- Subtle Architectural Futsal Pitch Blueprint (Interactive Pointer Parallax) --}}
            <svg
                data-auth-court-svg
                viewBox="0 0 640 820"
                fill="none"
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 w-full h-full opacity-[0.11] transition-transform duration-300 ease-out"
                preserveAspectRatio="xMidYMid slice"
            >
                <rect x="48" y="48" width="544" height="724" stroke="#ffffff" stroke-width="1.5" />
                <line x1="48" y1="410" x2="592" y2="410" stroke="#ffffff" stroke-width="1.5" />
                <circle cx="320" cy="410" r="88" stroke="#ffffff" stroke-width="1.5" />
                <circle cx="320" cy="410" r="4" fill="#ffffff" />
                {{-- Top & bottom penalty arcs --}}
                <path d="M 190 48 A 130 130 0 0 0 450 48" stroke="#ffffff" stroke-width="1.5" />
                <path d="M 190 772 A 130 130 0 0 1 450 772" stroke="#ffffff" stroke-width="1.5" />
                <rect x="268" y="34" width="104" height="14" stroke="#ffffff" stroke-width="1.5" />
                <rect x="268" y="772" width="104" height="14" stroke="#ffffff" stroke-width="1.5" />
                {{-- Subtle corner arcs --}}
                <path d="M 48 76 A 28 28 0 0 0 76 48" stroke="#ffffff" stroke-width="1.5" />
                <path d="M 564 48 A 28 28 0 0 0 592 76" stroke="#ffffff" stroke-width="1.5" />
                <path d="M 48 744 A 28 28 0 0 1 76 772" stroke="#ffffff" stroke-width="1.5" />
                <path d="M 564 772 A 28 28 0 0 1 592 744" stroke="#ffffff" stroke-width="1.5" />
            </svg>

            {{-- Top Brand Wordmark --}}
            <div class="relative z-10 flex items-center justify-between">
                <a href="{{ route('public.home') }}" class="inline-flex items-center gap-3 group">
                    @if ($tournament?->logoUrl())
                        <img src="{{ $tournament->logoUrl() }}" alt="Logo {{ $tournament->name }}" class="w-12 h-12 object-contain shrink-0 drop-shadow-[0_4px_12px_rgba(0,0,0,0.45)] transition-transform duration-200 group-hover:scale-105">
                    @else
                        <span class="w-10 h-10 rounded-lg bg-[var(--blue)] grid place-items-center font-extrabold text-base text-white transition-transform duration-200 group-hover:scale-105">
                            B
                        </span>
                    @endif
                    <span class="leading-tight">
                        <span class="block text-sm font-extrabold tracking-[0.12em] uppercase">BOSFEST</span>
                        <span class="block text-[10px] font-medium tracking-[0.16em] uppercase text-[#8da2c9]">Sport Management</span>
                    </span>
                </a>

                <span class="text-[11px] font-semibold tracking-wider uppercase text-[#8da2c9]">
                    Matchday Desk
                </span>
            </div>

            {{-- Main Editorial Copy + Real Tournament Ledger --}}
            <div class="relative z-10 max-w-md my-auto py-12">
                <p class="text-[11px] font-bold tracking-[0.18em] uppercase text-[#86a6eb] mb-4">
                    {{ $tournament->name ?? 'STM CUP 2026' }} · SMK Negeri 2 Garut
                </p>

                <h2 class="text-4xl xl:text-[2.75rem] font-extrabold tracking-tight leading-[1.08] text-white">
                    Panel Operasional Pertandingan.
                </h2>

                <p class="text-sm text-[#a8badb] mt-5 leading-relaxed">
                    Kelola skor langsung, susunan pemain, pengesahan hasil resmi, hingga laporan pertandingan dari satu meja kerja panitia.
                </p>

                {{-- Hairline Swiss Scoreboard Ledger (Real DB Numbers) --}}
                <dl class="mt-10 pt-6 border-t border-white/15 grid grid-cols-3 gap-6">
                    <div>
                        <dt class="text-[11px] font-medium text-[#8da2c9]">Tim Peserta</dt>
                        <dd class="text-2xl font-extrabold tabular-nums text-white mt-1">{{ $totalTeams }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-medium text-[#8da2c9]">Laga Disahkan</dt>
                        <dd class="text-2xl font-extrabold tabular-nums text-white mt-1">
                            {{ $completedMatches }}<span class="text-sm font-semibold text-[#7d93bd]">/{{ $totalMatches }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-medium text-[#8da2c9]">Format</dt>
                        <dd class="text-2xl font-extrabold text-white mt-1">36 KO</dd>
                    </div>
                </dl>
            </div>

            {{-- Bottom Navigation --}}
            <div class="relative z-10 flex items-center justify-between pt-6 border-t border-white/12 text-xs text-[#8da2c9]">
                <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2 font-semibold text-white hover:text-[#9ec0ff] transition-colors">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Portal Publik</span>
                </a>
                <span>&copy; {{ date('Y') }} BOSFEST</span>
            </div>
        </aside>

        {{-- Right Workspace: Calm, Focused, Crisp Login Form --}}
        <main class="flex flex-col justify-between bg-white px-6 py-8 sm:px-12 lg:px-16">
            {{-- Mobile Top Bar --}}
            <div class="flex lg:hidden items-center justify-between">
                <a href="{{ route('public.home') }}" class="inline-flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-[var(--blue)] grid place-items-center font-extrabold text-sm text-white">B</span>
                    <span class="font-extrabold tracking-wider text-sm text-[#101d3b]">BOSFEST</span>
                </a>
                <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#475569] hover:text-[#101d3b]">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    Portal Publik
                </a>
            </div>

            {{-- Centered Form Container --}}
            <div class="w-full max-w-[380px] mx-auto my-auto py-10">
                <div class="mb-8">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[var(--blue)] mb-2">
                        Panel Panitia
                    </p>
                    <h1 class="text-2xl sm:text-[1.75rem] font-extrabold tracking-tight text-[#101d3b]">
                        Masuk ke Akun Anda
                    </h1>
                    <p class="text-sm text-[#64748b] mt-1.5">
                        Gunakan email dan kata sandi panitia {{ $tournament->name ?? 'STM CUP 2026' }}.
                    </p>
                </div>

                @if (session('toast'))
                    <x-ui.alert variant="success" class="mb-5">{{ session('toast') }}</x-ui.alert>
                @endif

                @if ($errors->any())
                    <div class="mb-5 animate-auth-shake">
                        <x-ui.alert variant="danger">
                            {{ $errors->first() }}
                        </x-ui.alert>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-5" data-auth-form>
                    @csrf

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-xs font-bold text-[#334155] mb-1.5">
                            Email
                        </label>
                        <div class="relative">
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="email"
                                data-auth-email
                                placeholder="nama@bosfest.local"
                                class="w-full rounded-xl border border-[#d6dfec] bg-white px-3.5 py-3 pr-10 text-sm text-[#101d3b] placeholder:text-[#94a3b8] transition-all duration-150 focus:border-[#101d3b] focus:ring-3 focus:ring-[#101d3b]/8 focus:outline-none"
                            >
                            <span
                                data-email-valid
                                class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[#168b67] opacity-0 scale-75 transition-all duration-150"
                                aria-hidden="true"
                            >
                                <i data-lucide="check" class="w-4 h-4"></i>
                            </span>
                        </div>
                    </div>

                    {{-- Password --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-bold text-[#334155]">
                                Kata Sandi
                            </label>
                            <span
                                data-caps-warning
                                class="hidden text-[11px] font-bold text-amber-700"
                            >
                                Caps Lock aktif
                            </span>
                        </div>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                data-auth-password
                                placeholder="Masukkan kata sandi"
                                class="w-full rounded-xl border border-[#d6dfec] bg-white px-3.5 py-3 pr-11 text-sm text-[#101d3b] placeholder:text-[#94a3b8] transition-all duration-150 focus:border-[#101d3b] focus:ring-3 focus:ring-[#101d3b]/8 focus:outline-none"
                            >
                            <button
                                type="button"
                                data-password-toggle
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg grid place-items-center text-[#64748b] hover:text-[#101d3b] hover:bg-[#f1f5f9] transition-colors cursor-pointer"
                            >
                                <span data-eye-show><i data-lucide="eye" class="w-4 h-4"></i></span>
                                <span data-eye-hide class="hidden"><i data-lucide="eye-off" class="w-4 h-4"></i></span>
                            </button>
                        </div>
                    </div>

                    {{-- Remember --}}
                    <div class="flex items-center justify-between text-xs">
                        <label class="inline-flex items-center gap-2 text-[#475569] font-medium cursor-pointer select-none">
                            <input
                                type="checkbox"
                                name="remember"
                                class="w-4 h-4 rounded border-[#cbd5e1] text-[#101d3b] focus:ring-[#101d3b]/20 cursor-pointer"
                            >
                            <span>Ingat sesi saya</span>
                        </label>
                    </div>

                    {{-- Crisp Solid Submit Button --}}
                    <button
                        type="submit"
                        data-auth-submit
                        class="group w-full rounded-xl bg-[#101d3b] hover:bg-[#192b54] active:scale-[0.99] px-5 py-3.5 text-sm font-bold text-white transition-all duration-150 cursor-pointer flex items-center justify-center gap-2"
                    >
                        <span data-submit-idle class="inline-flex items-center gap-2">
                            <span>Masuk Panel Panitia</span>
                            <i data-lucide="arrow-right" class="w-4 h-4 transition-transform duration-150 group-hover:translate-x-0.5"></i>
                        </span>
                        <span data-submit-busy class="hidden items-center gap-2">
                            <svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span>Memverifikasi...</span>
                        </span>
                    </button>
                </form>

                {{-- Subtle Expandable Role Directory (Clean by default, interactive on click) --}}
                <div class="mt-8 pt-6 border-t border-[#e8eef6]">
                    <button
                        type="button"
                        data-role-drawer-toggle
                        aria-expanded="false"
                        class="w-full flex items-center justify-between text-xs font-semibold text-[#475569] hover:text-[#101d3b] transition-colors cursor-pointer"
                    >
                        <span>Lihat tingkatan akses panitia</span>
                        <i data-lucide="chevron-down" data-role-drawer-icon class="w-4 h-4 transition-transform duration-200"></i>
                    </button>

                    <div data-role-drawer class="hidden mt-3 space-y-2 text-xs text-[#64748b]">
                        <div class="flex items-baseline justify-between py-1.5 border-b border-[#f1f5f9]">
                            <span class="font-bold text-[#101d3b]">Super Admin</span>
                            <span>Seluruh modul, akun &amp; audit</span>
                        </div>
                        <div class="flex items-baseline justify-between py-1.5 border-b border-[#f1f5f9]">
                            <span class="font-bold text-[#101d3b]">Admin</span>
                            <span>Jadwal, tim, tiket &amp; konten</span>
                        </div>
                        <div class="flex items-baseline justify-between py-1.5 border-b border-[#f1f5f9]">
                            <span class="font-bold text-[#101d3b]">Match Commissioner</span>
                            <span>Pengesahan skor, DSP &amp; laporan</span>
                        </div>
                        <div class="flex items-baseline justify-between py-1.5">
                            <span class="font-bold text-[#101d3b]">Operator Live</span>
                            <span>Timer lapangan, gol &amp; kartu</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quiet Footer --}}
            <div class="text-center lg:text-left text-[11px] text-[#94a3b8]">
                Akses dicatat secara otomatis oleh sistem audit BOSFEST.
            </div>
        </main>
    </div>
</x-layouts.guest>
