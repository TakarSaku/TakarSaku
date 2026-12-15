@php
    $navCadangan = $persenCadangan ?? (int) request()->query('cadangan', 5);
    if (! in_array($navCadangan, [0, 5, 10, 15, 20], true)) {
        $navCadangan = 5;
    }

    $navTahun = $selectedTahun ?? (is_numeric(request()->query('tahun')) ? (int) request()->query('tahun') : now()->year);
    $navBulan = $selectedBulan ?? (string) request()->query('bulan', now()->format('m'));
    $navPeriodeForCreate = $activePeriode
        ?? ($navBulan !== 'all' && preg_match('/^(0[1-9]|1[0-2])$/', $navBulan) === 1
            ? sprintf('%04d-%s', $navTahun, $navBulan)
            : now()->format('Y-m'));

    $baseDashParams = [
        'tahun' => $navTahun,
        'bulan' => $navBulan,
        'cadangan' => $navCadangan,
    ];

    $isRingkasan = request()->routeIs('dashboard') && ($activeTab ?? 'ringkasan') === 'ringkasan';
    $isRincian = request()->routeIs('dashboard') && ($activeTab ?? '') === 'rincian';
    $isRiwayat = request()->routeIs('transaksi.*');
    $isCreatePos = request()->routeIs('pos.create');

    $userName = auth()->user()->name;
    $userEmail = auth()->user()->email;
    $userInitials = collect(preg_split('/\s+/', trim($userName)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'U';
@endphp
<!DOCTYPE html>
<html lang="id" class="{{ ($currentTheme ?? 'light') === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — TakarSaku</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface-light text-neutral-900 dark:bg-surface-dark dark:text-neutral-100 font-sans antialiased transition-colors duration-200">
    <div
        x-data="{
            collapsed: localStorage.getItem('takarsaku_sidebar_collapsed') === '1',
            mobileOpen: false,
            dark: {{ ($currentTheme ?? 'light') === 'dark' ? 'true' : 'false' }},
            deleteModalOpen: false,
            deleteUrl: '',
            deleteLabel: '',
            deleteTitle: 'Hapus Pos Pengeluaran?',
            deleteDescription: 'akan dihapus permanen dari catatan periode ini.',
            deleteConfirmText: 'Ya, Hapus',
            toggleSidebar() {
                this.collapsed = !this.collapsed;
                localStorage.setItem('takarsaku_sidebar_collapsed', this.collapsed ? '1' : '0');
            },
            async toggleTheme() {
                const previous = this.dark;
                this.dark = !this.dark;
                document.documentElement.classList.toggle('dark', this.dark);

                try {
                    const response = await fetch('{{ route('preferences.theme') }}', {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({ theme: this.dark ? 'dark' : 'light' })
                    });
                    if (!response.ok) {
                        throw new Error('Gagal menyimpan preferensi tema');
                    }
                } catch {
                    this.dark = previous;
                    document.documentElement.classList.toggle('dark', this.dark);
                }
            },
            openDeleteModal(detail) {
                this.deleteUrl = detail.url;
                this.deleteLabel = detail.label;
                this.deleteTitle = detail.title ?? 'Hapus Pos Pengeluaran?';
                this.deleteDescription = detail.description ?? 'akan dihapus permanen dari catatan periode ini.';
                this.deleteConfirmText = detail.confirmText ?? 'Ya, Hapus';
                this.deleteModalOpen = true;
            }
        }"
        @open-delete-modal.window="openDeleteModal($event.detail)"
        @keydown.escape.window="mobileOpen = false; deleteModalOpen = false"
        class="min-h-screen flex"
    >
        {{-- Backdrop Drawer Mobile --}}
        <div
            x-cloak
            x-show="mobileOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileOpen = false"
            class="fixed inset-0 z-40 bg-black/50 backdrop-blur-[1px] lg:hidden"
            aria-hidden="true"
        ></div>

        {{-- Sidebar Deep Forest --}}
        <aside
            :class="[
                collapsed ? 'lg:w-[72px]' : 'lg:w-60',
                mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
            ]"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-forest dark:bg-forest-dark text-white border-r border-white/10 flex flex-col justify-between transition-[width,transform] duration-200 sidebar-ease"
            aria-label="Navigasi Utama"
        >
            <div>
                <div
                    :class="collapsed ? 'lg:justify-center lg:px-2' : 'justify-between px-4'"
                    class="h-16 flex items-center border-b border-white/10"
                >
                    <a
                        href="{{ route('dashboard', ['tab' => 'ringkasan', ...$baseDashParams]) }}"
                        class="flex items-center min-w-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-accent rounded-lg"
                        aria-label="TakarSaku — Ringkasan"
                    >
                        <span :class="collapsed ? 'lg:hidden' : ''">
                            <x-brand-logo variant="on-forest" size="sm" :show-text="true" />
                        </span>
                        <span x-cloak :class="collapsed ? 'hidden lg:inline-flex' : 'hidden'">
                            <x-brand-logo variant="on-forest" size="sm" :show-text="false" />
                        </span>
                    </a>

                    <button
                        type="button"
                        @click="mobileOpen = false"
                        class="lg:hidden p-2 rounded-lg text-white/75 hover:text-white hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-accent cursor-pointer"
                        aria-label="Tutup menu navigasi"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        x-show="!collapsed"
                        @click="toggleSidebar()"
                        class="hidden lg:inline-flex p-1.5 rounded-lg text-white/70 hover:text-white hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-accent transition cursor-pointer"
                        aria-label="Ciutkan sidebar"
                        title="Ciutkan sidebar"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m11 17-5-5 5-5" />
                            <path d="m18 17-5-5 5-5" />
                        </svg>
                    </button>
                </div>

                <div x-cloak x-show="collapsed" class="hidden lg:flex justify-center pt-3">
                    <button
                        type="button"
                        @click="toggleSidebar()"
                        class="group relative w-11 h-9 rounded-lg flex items-center justify-center text-white/70 hover:text-white hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-accent transition cursor-pointer"
                        aria-label="Buka sidebar"
                    >
                        <svg class="w-4 h-4 rotate-180 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m11 17-5-5 5-5" />
                            <path d="m18 17-5-5 5-5" />
                        </svg>
                        <span class="pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-neutral-900 text-white text-xs font-medium whitespace-nowrap shadow-lg border border-white/10 opacity-0 translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 group-focus-visible:opacity-100 group-focus-visible:translate-x-0 transition-all duration-150 z-50">
                            Buka Sidebar
                        </span>
                    </button>
                </div>

                <nav class="px-3 py-4 space-y-1.5" aria-label="Menu Dashboard">
                    <p
                        :class="collapsed ? 'lg:hidden' : ''"
                        class="px-3 pb-1 text-[11px] font-mono uppercase tracking-wider text-white/45"
                    >
                        Menu Utama
                    </p>

                    <a
                        href="{{ route('dashboard', ['tab' => 'ringkasan', ...$baseDashParams]) }}"
                        @if ($isRingkasan) aria-current="page" @endif
                        :class="collapsed ? 'lg:justify-center lg:px-0' : 'px-3'"
                        class="group relative h-11 rounded-xl flex items-center gap-3 text-sm transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-accent {{ $isRingkasan ? 'bg-lime-accent text-forest font-semibold shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10 font-medium' }}"
                        aria-label="Ringkasan Anggaran"
                    >
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="7" height="9" x="3" y="3" rx="1.5" />
                            <rect width="7" height="5" x="14" y="3" rx="1.5" />
                            <rect width="7" height="9" x="14" y="12" rx="1.5" />
                            <rect width="7" height="5" x="3" y="16" rx="1.5" />
                        </svg>
                        <span :class="collapsed ? 'lg:hidden' : ''" class="whitespace-nowrap">Ringkasan</span>
                        <span x-cloak x-show="collapsed" class="hidden lg:block pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-neutral-900 text-white text-xs font-medium whitespace-nowrap shadow-lg border border-white/10 opacity-0 translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 group-focus-visible:opacity-100 group-focus-visible:translate-x-0 transition-all duration-150 z-50">
                            Ringkasan
                        </span>
                    </a>

                    <a
                        href="{{ route('dashboard', ['tab' => 'rincian', ...$baseDashParams]) }}"
                        @if ($isRincian) aria-current="page" @endif
                        :class="collapsed ? 'lg:justify-center lg:px-0' : 'px-3'"
                        class="group relative h-11 rounded-xl flex items-center gap-3 text-sm transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-accent {{ $isRincian ? 'bg-lime-accent text-forest font-semibold shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10 font-medium' }}"
                        aria-label="Rincian Alokasi"
                    >
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="18" height="18" x="3" y="3" rx="2" />
                            <path d="M3 9h18" />
                            <path d="M3 15h18" />
                            <path d="M9 9v12" />
                        </svg>
                        <span :class="collapsed ? 'lg:hidden' : ''" class="whitespace-nowrap">Rincian Alokasi</span>
                        <span x-cloak x-show="collapsed" class="hidden lg:block pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-neutral-900 text-white text-xs font-medium whitespace-nowrap shadow-lg border border-white/10 opacity-0 translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 group-focus-visible:opacity-100 group-focus-visible:translate-x-0 transition-all duration-150 z-50">
                            Rincian Alokasi
                        </span>
                    </a>

                    <a
                        href="{{ route('transaksi.index', $baseDashParams) }}"
                        @if ($isRiwayat) aria-current="page" @endif
                        :class="collapsed ? 'lg:justify-center lg:px-0' : 'px-3'"
                        class="group relative h-11 rounded-xl flex items-center gap-3 text-sm transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-accent {{ $isRiwayat ? 'bg-lime-accent text-forest font-semibold shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10 font-medium' }}"
                        aria-label="Riwayat Transaksi"
                    >
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z" />
                            <path d="M8 7h8" />
                            <path d="M8 11h8" />
                            <path d="M8 15h5" />
                        </svg>
                        <span :class="collapsed ? 'lg:hidden' : ''" class="whitespace-nowrap">Riwayat Transaksi</span>
                        <span x-cloak x-show="collapsed" class="hidden lg:block pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-neutral-900 text-white text-xs font-medium whitespace-nowrap shadow-lg border border-white/10 opacity-0 translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 group-focus-visible:opacity-100 group-focus-visible:translate-x-0 transition-all duration-150 z-50">
                            Riwayat Transaksi
                        </span>
                    </a>

                    <a
                        href="{{ route('pos.create', ['periode' => $navPeriodeForCreate]) }}"
                        @if ($isCreatePos) aria-current="page" @endif
                        :class="collapsed ? 'lg:justify-center lg:px-0' : 'px-3'"
                        class="group relative h-11 rounded-xl flex items-center gap-3 text-sm transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-accent {{ $isCreatePos ? 'bg-lime-accent text-forest font-semibold shadow-xs' : 'text-white/80 hover:text-white hover:bg-white/10 font-medium' }}"
                        aria-label="Tambah Pos Pengeluaran"
                    >
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="18" height="18" x="3" y="3" rx="2" />
                            <path d="M12 8v8" />
                            <path d="M8 12h8" />
                        </svg>
                        <span :class="collapsed ? 'lg:hidden' : ''" class="whitespace-nowrap">Tambah Pos</span>
                        <span x-cloak x-show="collapsed" class="hidden lg:block pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-neutral-900 text-white text-xs font-medium whitespace-nowrap shadow-lg border border-white/10 opacity-0 translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 group-focus-visible:opacity-100 group-focus-visible:translate-x-0 transition-all duration-150 z-50">
                            Tambah Pos
                        </span>
                    </a>
                </nav>
            </div>

            <div class="p-3 border-t border-white/10 space-y-2">
                <button
                    type="button"
                    @click="toggleTheme()"
                    :class="collapsed ? 'lg:justify-center lg:px-0' : 'px-3'"
                    class="group relative w-full h-10 rounded-xl flex items-center gap-3 text-sm text-white/80 hover:text-white hover:bg-white/10 transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-accent cursor-pointer"
                    :aria-label="dark ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'"
                >
                    <svg x-show="dark" x-cloak class="w-5 h-5 shrink-0 text-lime-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2" /><path d="M12 20v2" />
                        <path d="m4.93 4.93 1.41 1.41" /><path d="m17.66 17.66 1.41 1.41" />
                        <path d="M2 12h2" /><path d="M20 12h2" />
                        <path d="m6.34 17.66-1.41 1.41" /><path d="m19.07 4.93-1.41 1.41" />
                    </svg>
                    <svg x-show="!dark" class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                    </svg>
                    <span :class="collapsed ? 'lg:hidden' : ''" class="whitespace-nowrap" x-text="dark ? 'Mode Terang' : 'Mode Gelap'"></span>
                    <span x-cloak x-show="collapsed" x-text="dark ? 'Mode Terang' : 'Mode Gelap'" class="hidden lg:block pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-neutral-900 text-white text-xs font-medium whitespace-nowrap shadow-lg border border-white/10 opacity-0 translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 group-focus-visible:opacity-100 group-focus-visible:translate-x-0 transition-all duration-150 z-50"></span>
                </button>

                <div
                    :class="collapsed ? 'lg:justify-center lg:px-0' : 'px-3'"
                    class="group relative py-2 rounded-xl bg-white/5 flex items-center gap-3"
                >
                    <span class="w-8 h-8 shrink-0 rounded-lg bg-white/15 text-lime-accent font-mono text-xs font-semibold flex items-center justify-center">
                        {{ $userInitials }}
                    </span>
                    <div :class="collapsed ? 'lg:hidden' : ''" class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-white truncate">{{ $userName }}</p>
                        <p class="text-[11px] text-white/60 truncate font-mono">{{ $userEmail }}</p>
                    </div>
                    <span x-cloak x-show="collapsed" class="hidden lg:block pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-neutral-900 text-white text-xs whitespace-nowrap shadow-lg border border-white/10 opacity-0 translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 group-focus-visible:opacity-100 group-focus-visible:translate-x-0 transition-all duration-150 z-50">
                        <span class="block font-semibold">{{ $userName }}</span>
                        <span class="block text-[11px] text-neutral-400 font-mono">{{ $userEmail }}</span>
                    </span>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        :class="collapsed ? 'lg:justify-center lg:px-0' : 'px-3'"
                        class="group relative w-full h-10 rounded-xl flex items-center gap-3 text-sm text-rose-200/90 hover:text-white hover:bg-rose-500/20 transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400 cursor-pointer"
                        aria-label="Keluar dari akun"
                    >
                        <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <polyline points="16 17 21 12 16 7" />
                            <line x1="21" x2="9" y1="12" y2="12" />
                        </svg>
                        <span :class="collapsed ? 'lg:hidden' : ''" class="whitespace-nowrap">Keluar</span>
                        <span x-cloak x-show="collapsed" class="hidden lg:block pointer-events-none absolute left-full ml-3 px-2.5 py-1.5 rounded-lg bg-neutral-900 text-white text-xs font-medium whitespace-nowrap shadow-lg border border-white/10 opacity-0 translate-x-1 group-hover:opacity-100 group-hover:translate-x-0 group-focus-visible:opacity-100 group-focus-visible:translate-x-0 transition-all duration-150 z-50">
                            Keluar
                        </span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Area Kerja Utama --}}
        <div
            :class="collapsed ? 'lg:pl-[72px]' : 'lg:pl-60'"
            class="flex-1 min-w-0 flex flex-col transition-[padding] duration-200 sidebar-ease"
        >
            <header class="lg:hidden sticky top-0 z-30 h-14 px-4 bg-white/90 dark:bg-surface-dark-card/90 backdrop-blur border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between">
                <button
                    type="button"
                    @click="mobileOpen = true"
                    class="p-2 -ml-2 rounded-lg text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-forest cursor-pointer"
                    aria-label="Buka menu navigasi"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="4" x2="20" y1="6" y2="6" />
                        <line x1="4" x2="20" y1="12" y2="12" />
                        <line x1="4" x2="20" y1="18" y2="18" />
                    </svg>
                </button>

                <a href="{{ route('dashboard', ['tab' => 'ringkasan', ...$baseDashParams]) }}" aria-label="TakarSaku — Ringkasan">
                    <x-brand-logo size="sm" />
                </a>

                <a
                    href="{{ route('pos.create', ['periode' => $navPeriodeForCreate]) }}"
                    class="p-2 -mr-2 rounded-lg text-forest dark:text-lime-accent hover:bg-neutral-100 dark:hover:bg-neutral-800"
                    aria-label="Tambah Pos Baru"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14" />
                        <path d="M5 12h14" />
                    </svg>
                </a>
            </header>

            <main class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-5 lg:px-6 py-6 lg:py-7">
                @if (session('status'))
                    <div
                        x-data="{ visible: true }"
                        x-show="visible"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-1"
                        role="status"
                        class="mb-6 px-4 py-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-900 dark:text-emerald-200 flex items-center justify-between gap-3 text-sm"
                    >
                        <div class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 6 9 17l-5-5" />
                            </svg>
                            <span>{{ session('status') }}</span>
                        </div>
                        <button
                            type="button"
                            @click="visible = false"
                            class="p-1 rounded-lg text-emerald-700/70 dark:text-emerald-300/70 hover:text-emerald-900 dark:hover:text-emerald-100 cursor-pointer"
                            aria-label="Tutup notifikasi"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 6 6 18" />
                                <path d="m6 6 12 12" />
                            </svg>
                        </button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

        {{-- Modal Konfirmasi Hapus (Fleksibel untuk Pos & Transaksi) --}}
        <div
            x-cloak
            x-show="deleteModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-modal-title"
        >
            <div
                x-show="deleteModalOpen"
                x-transition:enter="transition-opacity ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="deleteModalOpen = false"
                class="fixed inset-0 bg-black/55 backdrop-blur-[1px]"
                aria-hidden="true"
            ></div>

            <div
                x-show="deleteModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative w-full max-w-md rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-800 p-6 shadow-xl"
            >
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 shrink-0 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 6h18" />
                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                            <line x1="10" x2="10" y1="11" y2="17" />
                            <line x1="14" x2="14" y1="11" y2="17" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 id="delete-modal-title" class="text-base font-bold text-neutral-900 dark:text-neutral-100" x-text="deleteTitle"></h2>
                        <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">
                            <span class="font-semibold text-neutral-900 dark:text-neutral-100" x-text="deleteLabel"></span>
                            <span x-text="deleteDescription"></span>
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        @click="deleteModalOpen = false"
                        class="px-4 py-2 rounded-xl text-sm font-medium border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <form :action="deleteUrl" method="POST">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-xl text-sm font-semibold bg-rose-600 text-white hover:bg-rose-700 transition cursor-pointer"
                            x-text="deleteConfirmText"
                        ></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>