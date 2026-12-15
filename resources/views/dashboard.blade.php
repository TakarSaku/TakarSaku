@extends('layouts.app')

@section('title', ($activeTab === 'rincian' ? 'Rincian Alokasi' : 'Ringkasan Anggaran') . ' — ' . $periodeLabel)

@php
    $rp = static function (float|int|string $value): string {
        $num = (float) $value;
        $decimals = fmod(abs($num), 1.0) > 0.001 ? 2 : 0;

        return ($num < 0 ? '-Rp ' : 'Rp ') . number_format(abs($num), $decimals, ',', '.');
    };

    $totals = $summary['totals'];
    $kategoriStats = $summary['kategori_stats'];
    $perluPerhatian = $summary['perlu_perhatian'];

    $periodParams = [
        'tahun' => $selectedTahun,
        'bulan' => $selectedBulan,
        'cadangan' => $persenCadangan,
    ];
    $createPeriode = $activePeriode ?? now()->format('Y-m');

    $pdfParams = [
        'tahun' => $selectedTahun,
        'bulan' => $selectedBulan,
        'cadangan' => $persenCadangan,
        'kategori' => $activeTab === 'rincian' ? $selectedKategori : null,
        'q' => $activeTab === 'rincian' ? $search : null,
    ];
@endphp

@section('content')
    {{-- Header Halaman: Judul, Pemilih Periode (Bulan/Tahun), Simulasi Cadangan, Export PDF & Catat Cepat --}}
    <header class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 pb-5 border-b border-neutral-200 dark:border-neutral-800">
        <div>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Dashboard / <span class="text-neutral-800 dark:text-neutral-200 font-medium">{{ $activeTab === 'rincian' ? 'Rincian Alokasi' : 'Ringkasan' }}</span>
                <span class="mx-1.5 text-neutral-300 dark:text-neutral-700">&bull;</span>
                <span class="font-medium text-forest dark:text-lime-accent">{{ $periodeLabel }}</span>
            </p>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-neutral-100">
                {{ $activeTab === 'rincian' ? 'Rincian Alokasi Pengeluaran' : 'Ringkasan Uang Saku' }}
            </h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Pemilih Periode Bulan & Tahun --}}
            <form method="GET" action="{{ route('dashboard') }}" class="inline-flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="hidden" name="cadangan" value="{{ $persenCadangan }}">
                @if ($activeTab === 'rincian' && $search !== '')
                    <input type="hidden" name="q" value="{{ $search }}">
                @endif
                @if ($activeTab === 'rincian' && $selectedKategori !== '')
                    <input type="hidden" name="kategori" value="{{ $selectedKategori }}">
                @endif

                <label for="periode-bulan" class="sr-only">Pilih Bulan</label>
                <select
                    id="periode-bulan"
                    name="bulan"
                    onchange="this.form.submit()"
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-800 text-neutral-800 dark:text-neutral-200 focus:outline-none focus:border-forest dark:focus:border-lime-accent cursor-pointer"
                >
                    <option value="all" @selected($selectedBulan === 'all')>Semua Bulan</option>
                    @foreach ($bulanOptions as $kodeBulan => $namaBulan)
                        <option value="{{ $kodeBulan }}" @selected($selectedBulan === $kodeBulan)>
                            {{ $namaBulan }}
                        </option>
                    @endforeach
                </select>

                <label for="periode-tahun" class="sr-only">Pilih Tahun</label>
                <select
                    id="periode-tahun"
                    name="tahun"
                    onchange="this.form.submit()"
                    class="px-3 py-1.5 rounded-xl text-xs font-mono font-semibold bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-800 text-neutral-800 dark:text-neutral-200 focus:outline-none focus:border-forest dark:focus:border-lime-accent cursor-pointer"
                >
                    @foreach ($tahunOptions as $thn)
                        <option value="{{ $thn }}" @selected($selectedTahun === $thn)>{{ $thn }}</option>
                    @endforeach
                </select>
            </form>

            {{-- Simulasi Dana Cadangan, Export PDF & Catat Cepat --}}
            @if ($hasAnyPos)
                <div class="inline-flex items-center p-1 rounded-xl bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-800">
                    @foreach ($reserveOptions as $opsi)
                        @php
                            $isSelected = $persenCadangan === $opsi;
                            $reserveUrl = route('dashboard', array_filter([
                                'tab' => $activeTab,
                                'tahun' => $selectedTahun,
                                'bulan' => $selectedBulan,
                                'cadangan' => $opsi,
                                'q' => $activeTab === 'rincian' && $search !== '' ? $search : null,
                                'kategori' => $activeTab === 'rincian' && $selectedKategori !== '' ? $selectedKategori : null,
                            ], static fn ($v): bool => $v !== null));
                        @endphp
                        <a
                            href="{{ $reserveUrl }}"
                            class="px-2.5 py-1 rounded-lg text-xs tabular-angka font-semibold transition-colors duration-150 {{ $isSelected ? 'bg-forest text-white dark:bg-lime-accent dark:text-forest' : 'text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-neutral-100' }}"
                        >
                            {{ $opsi }}%
                        </a>
                    @endforeach
                </div>

                <x-export-pdf-button :params="$pdfParams" />

                <button
                    type="button"
                    @click="$dispatch('open-quick-spend', { locked: false })"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-forest text-white hover:bg-forest-light transition cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14" />
                        <path d="M5 12h14" />
                    </svg>
                    <span>Catat Cepat</span>
                </button>
            @endif
        </div>
    </header>

    {{-- Kartu Plafon Pendapatan Bulanan (selalu tampil di Empty State, Ringkasan, & Rincian) --}}
    <div class="mt-6">
        @include('partials._pendapatan_banner')
    </div>

    {{-- Kondisi 1: Empty State (Periode Ini Belum Memiliki Pos) --}}
    @if (! $hasAnyPos)
        <section class="mt-8 max-w-xl mx-auto text-center bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-800 rounded-2xl p-8 sm:p-10">
            <div class="w-12 h-12 mx-auto rounded-full bg-forest text-lime-accent flex items-center justify-center">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="18" height="18" x="3" y="4" rx="2" />
                    <path d="M16 2v4" />
                    <path d="M8 2v4" />
                    <path d="M3 10h18" />
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-bold text-neutral-900 dark:text-neutral-100">
                Belum Ada Pos pada {{ $periodeLabel }}
            </h2>
            <p class="mt-2 text-sm text-neutral-500 dark:text-neutral-400 leading-relaxed">
                @if (! $isAnnualView && $previousPeriodInfo !== null)
                    Terdapat <span class="font-semibold text-neutral-800 dark:text-neutral-200">{{ $previousPeriodInfo['count'] }} pos</span> pada {{ $previousPeriodInfo['label'] }}. Anda dapat menyalin alokasi bulan lalu dengan realisasi awal Rp 0 atau membuat pos baru dari awal.
                @else
                    Tambahkan pos pengeluaran pertama untuk mulai memantau sisa efektif, proporsi kategori, dan simulasi dana cadangan pada periode ini.
                @endif
            </p>

            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                @if (! $isAnnualView && $previousPeriodInfo !== null && $activePeriode !== null)
                    <form method="POST" action="{{ route('pos.copy-previous') }}">
                        @csrf
                        <input type="hidden" name="target_periode" value="{{ $activePeriode }}">
                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold bg-forest text-white hover:bg-forest-light transition cursor-pointer"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="14" height="14" x="8" y="8" rx="2" />
                                <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" />
                            </svg>
                            <span>Salin {{ $previousPeriodInfo['count'] }} Pos dari {{ $previousPeriodInfo['label'] }}</span>
                        </button>
                    </form>
                @endif

                <a
                    href="{{ route('pos.create', ['periode' => $createPeriode]) }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold transition {{ (! $isAnnualView && $previousPeriodInfo !== null) ? 'border border-neutral-300 dark:border-neutral-700 text-neutral-800 dark:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800' : 'bg-forest text-white hover:bg-forest-light' }}"
                >
                    <span>Tambah Pos Baru</span>
                </a>
            </div>
        </section>

    {{-- Kondisi 2: Tab Ringkasan (Editorial Bento Grid) --}}
    @elseif ($activeTab === 'ringkasan')
        <div class="mt-6 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                {{-- Sisa Aktual (Editorial Forest Signature Card) --}}
                <section class="relative overflow-hidden lg:col-span-7 rounded-2xl bg-forest text-white p-6 sm:p-7 flex flex-col justify-between ring-1 ring-inset ring-white/10 shadow-sm">
                    {{-- Ornamen Geometris Subtil (DNA Visual Halaman Login) --}}
                    <div class="pointer-events-none select-none absolute inset-0 overflow-hidden" aria-hidden="true">
                        <div class="hidden sm:block absolute right-14 -top-6 w-44 h-28 rounded-2xl border border-white/[0.07] bg-white/[0.02] -rotate-6"></div>
                        <div class="absolute -right-10 -bottom-14 w-52 h-52 rounded-full bg-lime-accent/[0.09]"></div>
                        <div class="absolute right-1 -bottom-20 w-44 h-44 rounded-full border border-lime-accent/20"></div>
                    </div>

                    <div class="relative z-10 flex items-start justify-between gap-4">
                        <div>
                            <div class="inline-flex items-center gap-2">
                                <span class="w-4 h-3 rounded-[3px] bg-lime-accent/90 shrink-0" aria-hidden="true"></span>
                                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-white/70">
                                    Sisa Aktual Sebelum Cadangan
                                </p>
                            </div>
                            <p class="mt-2.5 text-3xl sm:text-4xl font-bold tracking-tight tabular-angka text-white">
                                {{ $rp($totals['sisa_kotor']) }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2.5 shrink-0">
                            <span class="hidden sm:inline-flex items-center" aria-hidden="true">
                                <span class="w-3.5 h-3.5 rounded-full bg-lime-accent/90"></span>
                                <span class="-ml-1.5 w-3.5 h-3.5 rounded-full bg-white/30"></span>
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/15 backdrop-blur-xs font-mono text-xs font-medium text-white/95">
                                {{ $totals['jumlah_pos'] }} pos
                            </span>
                        </div>
                    </div>

                    <div class="relative z-10 mt-6 space-y-4">
                        <div class="grid grid-cols-3 gap-3 sm:gap-4 rounded-xl bg-white/[0.05] border border-white/10 px-4 py-3.5 backdrop-blur-xs">
                            <div>
                                <p class="text-[11px] text-white/65">Total Jatah</p>
                                <p class="mt-1 text-sm sm:text-base font-semibold tabular-angka text-white">
                                    {{ $rp($totals['total_jatah']) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] text-white/65">Realisasi Terpakai</p>
                                <p class="mt-1 text-sm sm:text-base font-semibold tabular-angka text-white">
                                    {{ $rp($totals['total_terpakai']) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] text-white/65">Tingkat Serapan</p>
                                <p class="mt-1 text-sm sm:text-base font-semibold tabular-angka text-lime-accent">
                                    {{ number_format($totals['persen_serapan'], 1, ',', '.') }}%
                                </p>
                            </div>
                        </div>

                        <div class="h-1.5 rounded-full bg-white/15 overflow-hidden">
                            <div
                                class="h-full rounded-full bg-lime-accent transition-all duration-300"
                                style="width: {{ min(100, max(0, $totals['persen_serapan'])) }}%"
                            ></div>
                        </div>
                    </div>
                </section>

                {{-- Sisa Efektif (Selaras dengan Kartu Sisa Aktual & Plafon Pendapatan) --}}
                <section class="lg:col-span-5 rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 p-6 sm:p-7 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-neutral-500 dark:text-neutral-400">
                                Sisa Efektif ({{ $persenCadangan }}%)
                            </p>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $totals['is_defisit_cadangan'] ? 'bg-rose-50 dark:bg-rose-500/15 border-rose-200/80 dark:border-rose-500/30 text-rose-700 dark:text-rose-300' : 'bg-emerald-50 dark:bg-emerald-500/15 border-emerald-200/80 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $totals['is_defisit_cadangan'] ? 'bg-rose-500' : 'bg-emerald-500' }}" aria-hidden="true"></span>
                                {{ $totals['status_efektif'] }}
                            </span>
                        </div>

                        <p class="mt-2.5 text-3xl sm:text-4xl font-bold tracking-tight tabular-angka {{ $totals['is_defisit_cadangan'] ? 'text-rose-600 dark:text-rose-400' : 'text-neutral-900 dark:text-neutral-100' }}">
                            {{ $rp($totals['sisa_efektif']) }}
                        </p>

                        <p class="mt-2.5 text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">
                            @if ($totals['is_defisit_cadangan'])
                                Realisasi melampaui batas aman dan menyentuh dana cadangan sebesar <span class="tabular-angka font-semibold text-rose-600 dark:text-rose-400">{{ $rp(abs($totals['sisa_efektif'])) }}</span>.
                            @else
                                Sisa ruang belanja setelah menyisihkan cadangan sebesar <span class="tabular-angka font-semibold text-neutral-800 dark:text-neutral-200">{{ $rp($totals['dana_cadangan']) }}</span>.
                            @endif
                        </p>
                    </div>

                    <dl class="mt-6 rounded-xl bg-surface-light dark:bg-surface-dark border border-neutral-200/80 dark:border-neutral-800 px-4 py-3.5 grid grid-cols-2 gap-4 text-xs">
                        <div>
                            <dt class="text-[11px] text-neutral-500 dark:text-neutral-400">Dana Cadangan</dt>
                            <dd class="mt-1 text-sm font-semibold tabular-angka text-neutral-900 dark:text-neutral-100">
                                {{ $rp($totals['dana_cadangan']) }}
                            </dd>
                        </div>
                        <div class="border-l border-neutral-200/80 dark:border-neutral-800 pl-4">
                            <dt class="text-[11px] text-neutral-500 dark:text-neutral-400">Total Transaksi</dt>
                            <dd class="mt-1 text-sm font-semibold tabular-angka text-neutral-900 dark:text-neutral-100">
                                <a
                                    href="{{ route('transaksi.index', $periodParams) }}"
                                    class="inline-flex items-center gap-1 hover:text-forest dark:hover:text-lime-accent underline-offset-2 hover:underline"
                                >
                                    <span>{{ $totals['total_frekuensi'] }} kali</span>
                                    <svg class="w-3.5 h-3.5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m9 18 6-6-6-6" />
                                    </svg>
                                </a>
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            {{-- Baris 2: Donat CSS + Progres Realisasi per Kategori --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <section class="lg:col-span-5 rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 p-6">
                    <h2 class="text-sm font-bold text-neutral-900 dark:text-neutral-100">
                        Proporsi Serapan Kategori
                    </h2>
                    <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                        Komposisi pengeluaran berdasarkan urutan prioritas.
                    </p>

                    <div class="mt-6 flex flex-col sm:flex-row lg:flex-col xl:flex-row items-center gap-6">
                        <div
                            class="w-38 h-38 shrink-0 rounded-full flex items-center justify-center transition-all duration-300"
                            style="background: {{ $summary['donat_gradient'] }}"
                            role="img"
                            aria-label="Grafik donat proporsi serapan kategori"
                        >
                            <div class="w-24 h-24 rounded-full bg-white dark:bg-surface-dark-card flex flex-col items-center justify-center text-center">
                                <span class="text-[10px] font-mono uppercase tracking-wider text-neutral-400">Serapan</span>
                                <span class="mt-0.5 text-lg font-bold tabular-angka text-neutral-900 dark:text-neutral-100">
                                    {{ number_format($totals['persen_serapan'], 1, ',', '.') }}%
                                </span>
                            </div>
                        </div>

                        <ul class="w-full divide-y divide-neutral-100 dark:divide-neutral-800/80 text-xs">
                            @foreach ($kategoriStats as $stat)
                                <li class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2.5 h-2.5 shrink-0 rounded-[3px]" style="background-color: {{ $stat['warna'] }}"></span>
                                        <span class="font-mono text-[10px] text-neutral-400">{{ $stat['prefix'] }}</span>
                                        <span class="font-medium text-neutral-700 dark:text-neutral-300 truncate">{{ $stat['label'] }}</span>
                                    </div>
                                    <span class="tabular-angka font-semibold text-neutral-900 dark:text-neutral-100 shrink-0">
                                        {{ number_format($stat['proporsi_serapan'], 1, ',', '.') }}%
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>

                <section class="lg:col-span-7 rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 p-6">
                    <h2 class="text-sm font-bold text-neutral-900 dark:text-neutral-100">
                        Progres Realisasi per Kategori
                    </h2>
                    <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                        Klik salah satu kategori untuk membuka tabel Rincian terfilter.
                    </p>

                    <div class="mt-4 divide-y divide-neutral-100 dark:divide-neutral-800/80">
                        @foreach ($kategoriStats as $stat)
                            <a
                                href="{{ route('dashboard', ['tab' => 'rincian', 'kategori' => $stat['label'], ...$periodParams]) }}"
                                class="group block py-3.5 first:pt-2 last:pb-0 -mx-2 px-2 rounded-lg hover:bg-surface-light dark:hover:bg-white/[0.02] transition-colors"
                            >
                                <div class="flex items-center justify-between gap-3 text-xs">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="px-1.5 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 font-mono text-[10px] font-semibold text-neutral-600 dark:text-neutral-300">
                                            {{ $stat['prefix'] }}
                                        </span>
                                        <span class="font-semibold text-neutral-900 dark:text-neutral-100 truncate group-hover:text-forest dark:group-hover:text-lime-accent transition-colors">
                                            {{ $stat['label'] }}
                                        </span>
                                        <span class="text-neutral-400">
                                            &middot; {{ $stat['jumlah_pos'] }} pos
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="tabular-angka text-neutral-600 dark:text-neutral-300">
                                            {{ $rp($stat['terpakai']) }} <span class="text-neutral-400">/ {{ $rp($stat['jatah_anggaran']) }}</span>
                                        </span>
                                        <svg class="w-3.5 h-3.5 text-neutral-400 group-hover:text-forest dark:group-hover:text-lime-accent group-hover:translate-x-0.5 transition-all" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m9 18 6-6-6-6" />
                                        </svg>
                                    </div>
                                </div>
                                <div class="mt-2 flex items-center gap-3">
                                    <div class="flex-1 h-1.5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-300"
                                            style="width: {{ min(100, max(0, $stat['persen_serapan'])) }}%; background-color: {{ $stat['warna'] }}"
                                        ></div>
                                    </div>
                                    <span class="w-11 text-right text-xs tabular-angka font-semibold text-neutral-800 dark:text-neutral-200">
                                        {{ number_format($stat['persen_serapan'], 0, ',', '.') }}%
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Baris 3: Daftar Perlu Perhatian --}}
            <section class="rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 p-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-neutral-200/80 dark:border-neutral-800">
                    <div>
                        <h2 class="text-sm font-bold text-neutral-900 dark:text-neutral-100">
                            Perlu Perhatian
                        </h2>
                        <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                            4 pos teratas dengan realisasi 80% atau lebih pada {{ $periodeLabel }}.
                        </p>
                    </div>
                    <a
                        href="{{ route('dashboard', ['tab' => 'rincian', ...$periodParams]) }}"
                        class="text-xs font-semibold text-forest dark:text-lime-accent hover:underline"
                    >
                        Buka Rincian Alokasi &rarr;
                    </a>
                </div>

                @if ($perluPerhatian === [])
                    <p class="pt-4 text-sm text-neutral-600 dark:text-neutral-400">
                        Seluruh pos pada periode ini masih berada di bawah batas 80% serapan.
                    </p>
                @else
                    <div class="divide-y divide-neutral-100 dark:divide-neutral-800/80">
                        @foreach ($perluPerhatian as $item)
                            <div class="py-3.5 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="px-2 py-0.5 rounded-md bg-neutral-100 dark:bg-neutral-800 font-mono text-xs font-semibold text-neutral-700 dark:text-neutral-300 shrink-0">
                                        {{ $item['kode'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100 truncate">
                                            {{ $item['nama_pos'] }}
                                        </p>
                                        <p class="text-xs text-neutral-500 dark:text-neutral-400">
                                            {{ $item['kategori']->value }}
                                            @if ($isAnnualView)
                                                &middot; {{ $item['periode_label'] }}
                                            @endif
                                            &middot; Level {{ $item['level_serapan'] }}/5
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-5 shrink-0">
                                    <div class="text-left sm:text-right">
                                        <p class="text-xs tabular-angka font-semibold text-neutral-900 dark:text-neutral-100">
                                            {{ $rp($item['terpakai']) }}
                                            <span class="font-normal text-neutral-400">/ {{ $rp($item['jatah_anggaran']) }}</span>
                                        </p>
                                        <p class="text-[11px] tabular-angka {{ $item['persen_serapan'] > 100 ? 'text-rose-600 dark:text-rose-400 font-semibold' : 'text-amber-600 dark:text-amber-400 font-semibold' }}">
                                            Serapan {{ number_format($item['persen_serapan'], 1, ',', '.') }}%
                                        </p>
                                    </div>

                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $item['status']->badgeClasses() }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                        {{ $item['status']->value }}
                                    </span>

                                    <a
                                        href="{{ route('pos.edit', $item['id']) }}"
                                        class="text-xs font-semibold text-forest dark:text-lime-accent hover:underline"
                                    >
                                        Ubah
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

    {{-- Kondisi 3: Tab Rincian Alokasi --}}
    @else
        <section class="mt-6 space-y-5">
            <form
                method="GET"
                action="{{ route('dashboard') }}"
                class="bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 rounded-2xl p-4 flex flex-col lg:flex-row lg:items-end gap-3"
            >
                <input type="hidden" name="tab" value="rincian">
                <input type="hidden" name="tahun" value="{{ $selectedTahun }}">
                <input type="hidden" name="bulan" value="{{ $selectedBulan }}">
                <input type="hidden" name="cadangan" value="{{ $persenCadangan }}">

                <div class="flex-1">
                    <label for="filter-q" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Cari Kode atau Nama Pos
                    </label>
                    <input
                        id="filter-q"
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Contoh: POK-02 atau Makan..."
                        class="w-full px-3.5 py-2 rounded-xl text-sm bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                    >
                </div>

                <div class="w-full lg:w-56">
                    <label for="filter-kategori" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Kategori
                    </label>
                    <select
                        id="filter-kategori"
                        name="kategori"
                        class="w-full px-3.5 py-2 rounded-xl text-sm bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                    >
                        <option value="">Semua Kategori</option>
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat->value }}" @selected($selectedKategori === $kat->value)>
                                {{ $kat->prefixKode() }} — {{ $kat->value }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-forest text-white hover:bg-forest-light transition cursor-pointer"
                    >
                        Terapkan
                    </button>

                    @if ($search !== '' || $selectedKategori !== '')
                        <a
                            href="{{ route('dashboard', ['tab' => 'rincian', ...$periodParams]) }}"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition"
                        >
                            Reset
                        </a>
                    @endif

                    <a
                        href="{{ route('pos.create', ['periode' => $createPeriode]) }}"
                        class="ml-auto lg:ml-1 inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold border border-forest dark:border-lime-accent text-forest dark:text-lime-accent hover:bg-forest hover:text-white dark:hover:bg-lime-accent dark:hover:text-forest transition"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14" />
                            <path d="M5 12h14" />
                        </svg>
                        <span>Tambah Pos</span>
                    </a>
                </div>
            </form>

            @if ($rincianItems->isEmpty())
                <div class="bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 rounded-2xl p-8 text-center">
                    <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">
                        Tidak ada pos yang cocok dengan filter saat ini.
                    </p>
                    <a
                        href="{{ route('dashboard', ['tab' => 'rincian', ...$periodParams]) }}"
                        class="mt-3 inline-block text-xs font-semibold text-forest dark:text-lime-accent hover:underline"
                    >
                        Tampilkan seluruh pos pada {{ $periodeLabel }}
                    </a>
                </div>
            @else
                {{-- Tampilan Desktop (>= 1280px): 7 Kolom Ringkas, Fit 100% Tanpa Scrollbar Horizontal --}}
                <div class="hidden xl:block bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 rounded-2xl overflow-hidden">
                    <table class="w-full table-auto text-left border-collapse text-[13px]">
                        <thead>
                            <tr class="border-b border-neutral-200 dark:border-neutral-800 bg-surface-light/80 dark:bg-surface-dark/50 text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-500 dark:text-neutral-400">
                                <th scope="col" class="py-3 pl-4 pr-2.5">Pos &amp; Kategori</th>
                                <th scope="col" class="py-3 px-2.5 text-right whitespace-nowrap">Realisasi / Jatah</th>
                                <th scope="col" class="py-3 px-2.5 text-right whitespace-nowrap">Sisa Efektif</th>
                                <th scope="col" class="py-3 px-2.5 whitespace-nowrap">Metode</th>
                                <th scope="col" class="py-3 px-2.5 w-32">Serapan</th>
                                <th scope="col" class="py-3 px-2.5 whitespace-nowrap">Status</th>
                                <th scope="col" class="py-3 pl-2.5 pr-4 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/80">
                            @foreach ($rincianItems as $item)
                                <tr class="hover:bg-surface-light/80 dark:hover:bg-white/[0.02] transition-colors">
                                    {{-- 1. Pos, Kode & Kategori --}}
                                    <td class="py-3 pl-4 pr-2.5 align-middle">
                                        <p class="font-semibold text-neutral-900 dark:text-neutral-100 leading-snug">
                                            {{ $item['nama_pos'] }}
                                        </p>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                                            <span class="font-mono text-[11px] font-semibold text-neutral-700 dark:text-neutral-300">
                                                {{ $item['kode'] }}
                                            </span>
                                            <span class="text-neutral-300 dark:text-neutral-700" aria-hidden="true">&middot;</span>
                                            <span class="inline-flex items-center gap-1">
                                                <span class="w-2 h-2 rounded-[2px] shrink-0" style="background-color: {{ $item['kategori']->warnaGrafik() }}"></span>
                                                <span>{{ $item['kategori']->value }}</span>
                                            </span>
                                            <span class="text-neutral-300 dark:text-neutral-700" aria-hidden="true">&middot;</span>
                                            <a
                                                href="{{ route('transaksi.index', ['tahun' => $selectedTahun, 'bulan' => $selectedBulan, 'pos_id' => $item['id'], 'cadangan' => $persenCadangan]) }}"
                                                class="font-mono text-[11px] text-neutral-500 hover:text-forest dark:hover:text-lime-accent underline-offset-2 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-forest dark:focus-visible:ring-lime-accent rounded"
                                                title="Lihat riwayat transaksi pos ini"
                                            >
                                                {{ $item['frekuensi_transaksi'] }}x
                                            </a>
                                            @if ($isAnnualView)
                                                <span class="text-neutral-300 dark:text-neutral-700" aria-hidden="true">&middot;</span>
                                                <span class="text-[11px] text-neutral-400">{{ $item['periode_label'] }}</span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- 2. Realisasi & Jatah --}}
                                    <td class="py-3 px-2.5 text-right align-middle tabular-angka whitespace-nowrap">
                                        <p class="font-semibold text-neutral-900 dark:text-neutral-100">
                                            {{ $rp($item['terpakai']) }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400">
                                            dari {{ $rp($item['jatah_anggaran']) }}
                                        </p>
                                    </td>

                                    {{-- 3. Sisa Efektif --}}
                                    <td class="py-3 px-2.5 text-right align-middle tabular-angka font-semibold whitespace-nowrap {{ $item['sisa_efektif'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                                        {{ $rp($item['sisa_efektif']) }}
                                    </td>

                                    {{-- 4. Metode Bayar --}}
                                    <td class="py-3 px-2.5 align-middle">
                                        <div class="flex flex-wrap gap-1 max-w-[132px]">
                                            @foreach ($item['metode_bayar'] as $metode)
                                                <span class="px-1.5 py-0.5 rounded-md text-[11px] font-medium bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 whitespace-nowrap">
                                                    {{ $metode }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>

                                    {{-- 5. Serapan --}}
                                    <td class="py-3 px-2.5 align-middle w-32">
                                        <div class="flex items-center justify-between text-xs mb-1">
                                            <span class="tabular-angka font-semibold text-neutral-900 dark:text-neutral-100">
                                                {{ number_format($item['persen_serapan'], 1, ',', '.') }}%
                                            </span>
                                            <span class="font-mono text-[10px] text-neutral-400">
                                                Lv.{{ $item['level_serapan'] }}
                                            </span>
                                        </div>
                                        <div class="h-1.5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                            <div
                                                class="h-full rounded-full transition-all duration-300"
                                                style="width: {{ min(100, max(0, $item['persen_serapan'])) }}%; background-color: {{ $item['persen_serapan'] > 100 ? '#e11d48' : ($item['persen_serapan'] >= 80 ? '#d97706' : '#15803d') }}"
                                            ></div>
                                        </div>
                                    </td>

                                    {{-- 6. Status --}}
                                    <td class="py-3 px-2.5 align-middle whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $item['status']->badgeClasses() }}">
                                            <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                            {{ $item['status']->value }}
                                        </span>
                                    </td>

                                    {{-- 7. Aksi --}}
                                    <td class="py-3 pl-2.5 pr-4 text-right align-middle whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                @click="$dispatch('open-quick-spend', { posId: {{ $item['id'] }}, locked: true })"
                                                class="inline-flex items-center gap-1 px-2 py-1.5 rounded-lg text-[11px] font-semibold bg-forest/10 text-forest dark:bg-lime-accent/15 dark:text-lime-accent hover:bg-forest hover:text-white dark:hover:bg-lime-accent dark:hover:text-forest transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest dark:focus-visible:ring-lime-accent cursor-pointer"
                                                aria-label="Catat pengeluaran cepat untuk {{ $item['kode'] }}"
                                                title="Catat pengeluaran cepat"
                                            >
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M12 5v14" />
                                                    <path d="M5 12h14" />
                                                </svg>
                                                <span>Catat</span>
                                            </button>
                                            <a
                                                href="{{ route('pos.edit', $item['id']) }}"
                                                class="p-1.5 rounded-lg text-neutral-500 hover:text-forest dark:hover:text-lime-accent hover:bg-neutral-100 dark:hover:bg-neutral-800 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest dark:focus-visible:ring-lime-accent"
                                                aria-label="Ubah {{ $item['kode'] }}"
                                                title="Ubah pos"
                                            >
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                                                    <path d="m15 5 4 4" />
                                                </svg>
                                            </a>
                                            <button
                                                type="button"
                                                @click="$dispatch('open-delete-modal', {
                                                    url: @js(route('pos.destroy', $item['id'])),
                                                    label: @js('Pos ' . $item['kode'] . ' — ' . $item['nama_pos']),
                                                    title: 'Hapus Pos Pengeluaran?',
                                                    description: 'akan dihapus permanen beserta seluruh riwayat transaksinya.',
                                                    confirmText: 'Ya, Hapus Pos'
                                                })"
                                                class="p-1.5 rounded-lg text-neutral-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-500/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 cursor-pointer"
                                                aria-label="Hapus {{ $item['kode'] }}"
                                                title="Hapus pos"
                                            >
                                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M3 6h18" />
                                                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-neutral-200 dark:border-neutral-700 bg-surface-light/90 dark:bg-surface-dark/70 text-[13px]">
                                <td class="py-3.5 pl-4 pr-2.5 font-semibold text-neutral-900 dark:text-neutral-100">
                                    Total Rekapitulasi
                                    <span class="block mt-0.5 font-normal text-xs text-neutral-500">
                                        {{ $rincianTotals['jumlah_pos'] }} pos &middot; {{ $rincianTotals['total_frekuensi'] }}x transaksi
                                    </span>
                                </td>
                                <td class="py-3.5 px-2.5 text-right tabular-angka whitespace-nowrap">
                                    <p class="font-semibold text-neutral-900 dark:text-neutral-100">
                                        {{ $rp($rincianTotals['total_terpakai']) }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] font-normal text-neutral-500 dark:text-neutral-400">
                                        dari {{ $rp($rincianTotals['total_jatah']) }}
                                    </p>
                                </td>
                                <td class="py-3.5 px-2.5 text-right tabular-angka font-semibold whitespace-nowrap {{ $rincianTotals['is_defisit_cadangan'] ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                                    {{ $rp($rincianTotals['sisa_efektif']) }}
                                </td>
                                <td class="py-3.5 px-2.5 text-xs">
                                    <span class="block text-[11px] text-neutral-500 dark:text-neutral-400">Cadangan {{ $persenCadangan }}%</span>
                                    <span class="tabular-angka font-semibold text-neutral-800 dark:text-neutral-200 whitespace-nowrap">
                                        {{ $rp($rincianTotals['dana_cadangan']) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-2.5 tabular-angka font-semibold text-neutral-900 dark:text-neutral-100 whitespace-nowrap">
                                    {{ number_format($rincianTotals['persen_serapan'], 1, ',', '.') }}%
                                </td>
                                <td colspan="2" class="py-3.5 pl-2.5 pr-4 text-right text-xs whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 font-semibold {{ $rincianTotals['is_defisit_cadangan'] ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $rincianTotals['is_defisit_cadangan'] ? 'bg-rose-500' : 'bg-emerald-500' }}" aria-hidden="true"></span>
                                        {{ $rincianTotals['status_efektif'] }}
                                    </span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Tampilan Tablet & Mobile (< 1280px): Kartu Responsif 1–2 Kolom Tanpa Scroll Samping --}}
                <div class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ($rincianItems as $item)
                        <article class="bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 rounded-2xl p-4 flex flex-col justify-between gap-3">
                            <div class="space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="px-1.5 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 font-mono text-[11px] font-semibold text-neutral-700 dark:text-neutral-300">
                                                {{ $item['kode'] }}
                                            </span>
                                            <h3 class="text-sm font-semibold text-neutral-900 dark:text-neutral-100 truncate">
                                                {{ $item['nama_pos'] }}
                                            </h3>
                                        </div>
                                        <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-neutral-500 dark:text-neutral-400">
                                            <span class="w-2 h-2 rounded-[2px] shrink-0" style="background-color: {{ $item['kategori']->warnaGrafik() }}"></span>
                                            <span>{{ $item['kategori']->value }}</span>
                                            <span aria-hidden="true">&middot;</span>
                                            <a
                                                href="{{ route('transaksi.index', ['tahun' => $selectedTahun, 'bulan' => $selectedBulan, 'pos_id' => $item['id'], 'cadangan' => $persenCadangan]) }}"
                                                class="font-mono text-[11px] hover:text-forest dark:hover:text-lime-accent hover:underline"
                                            >
                                                {{ $item['frekuensi_transaksi'] }}x
                                            </a>
                                            @if ($isAnnualView)
                                                <span aria-hidden="true">&middot;</span>
                                                <span>{{ $item['periode_label'] }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <span class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $item['status']->badgeClasses() }}">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current" aria-hidden="true"></span>
                                        {{ $item['status']->value }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-neutral-100 dark:border-neutral-800 text-xs">
                                    <div>
                                        <p class="text-[11px] text-neutral-500 dark:text-neutral-400">Jatah</p>
                                        <p class="mt-0.5 tabular-angka font-medium text-neutral-700 dark:text-neutral-300">
                                            {{ $rp($item['jatah_anggaran']) }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-[11px] text-neutral-500 dark:text-neutral-400">Terpakai</p>
                                        <p class="mt-0.5 tabular-angka font-semibold text-neutral-900 dark:text-neutral-100">
                                            {{ $rp($item['terpakai']) }}
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[11px] text-neutral-500 dark:text-neutral-400">Sisa Efektif</p>
                                        <p class="mt-0.5 tabular-angka font-semibold {{ $item['sisa_efektif'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                                            {{ $rp($item['sisa_efektif']) }}
                                        </p>
                                    </div>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="tabular-angka font-semibold text-neutral-900 dark:text-neutral-100">
                                            Serapan {{ number_format($item['persen_serapan'], 1, ',', '.') }}%
                                        </span>
                                        <span class="font-mono text-[10px] text-neutral-400">Lv.{{ $item['level_serapan'] }}</span>
                                    </div>
                                    <div class="h-1.5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-300"
                                            style="width: {{ min(100, max(0, $item['persen_serapan'])) }}%; background-color: {{ $item['persen_serapan'] > 100 ? '#e11d48' : ($item['persen_serapan'] >= 80 ? '#d97706' : '#15803d') }}"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-3 pt-2.5 border-t border-neutral-100 dark:border-neutral-800">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($item['metode_bayar'] as $metode)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">
                                            {{ $metode }}
                                        </span>
                                    @endforeach
                                </div>

                                <div class="inline-flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        @click="$dispatch('open-quick-spend', { posId: {{ $item['id'] }}, locked: true })"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-forest/10 text-forest dark:bg-lime-accent/15 dark:text-lime-accent hover:bg-forest hover:text-white dark:hover:bg-lime-accent dark:hover:text-forest transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest dark:focus-visible:ring-lime-accent cursor-pointer"
                                    >
                                        + Catat
                                    </button>
                                    <a
                                        href="{{ route('pos.edit', $item['id']) }}"
                                        class="p-1.5 rounded-lg text-neutral-500 hover:text-forest dark:hover:text-lime-accent hover:bg-neutral-100 dark:hover:bg-neutral-800 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest dark:focus-visible:ring-lime-accent"
                                        aria-label="Ubah {{ $item['kode'] }}"
                                    >
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                                            <path d="m15 5 4 4" />
                                        </svg>
                                    </a>
                                    <button
                                        type="button"
                                        @click="$dispatch('open-delete-modal', {
                                            url: @js(route('pos.destroy', $item['id'])),
                                            label: @js('Pos ' . $item['kode'] . ' — ' . $item['nama_pos']),
                                            title: 'Hapus Pos Pengeluaran?',
                                            description: 'akan dihapus permanen beserta seluruh riwayat transaksinya.',
                                            confirmText: 'Ya, Hapus Pos'
                                        })"
                                        class="p-1.5 rounded-lg text-neutral-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-500/10 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 cursor-pointer"
                                        aria-label="Hapus {{ $item['kode'] }}"
                                    >
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M3 6h18" />
                                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach

                    {{-- Ringkasan Rekapitulasi Tablet & Mobile --}}
                    <div class="md:col-span-2 rounded-2xl bg-surface-light dark:bg-surface-dark-card border-2 border-neutral-200 dark:border-neutral-700 p-4 space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <p class="font-bold text-neutral-900 dark:text-neutral-100">
                                Total Rekapitulasi ({{ $rincianTotals['jumlah_pos'] }} pos &middot; {{ $rincianTotals['total_frekuensi'] }}x)
                            </p>
                            <span class="inline-flex items-center gap-1.5 font-semibold {{ $rincianTotals['is_defisit_cadangan'] ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $rincianTotals['is_defisit_cadangan'] ? 'bg-rose-500' : 'bg-emerald-500' }}" aria-hidden="true"></span>
                                {{ $rincianTotals['status_efektif'] }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-neutral-200/80 dark:border-neutral-800">
                            <div>
                                <span class="text-neutral-500">Total Jatah</span>
                                <p class="mt-0.5 tabular-angka font-semibold text-neutral-900 dark:text-neutral-100">{{ $rp($rincianTotals['total_jatah']) }}</p>
                            </div>
                            <div>
                                <span class="text-neutral-500">Total Terpakai</span>
                                <p class="mt-0.5 tabular-angka font-semibold text-neutral-900 dark:text-neutral-100">{{ $rp($rincianTotals['total_terpakai']) }}</p>
                            </div>
                            <div>
                                <span class="text-neutral-500">Sisa Efektif</span>
                                <p class="mt-0.5 tabular-angka font-semibold {{ $rincianTotals['is_defisit_cadangan'] ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">{{ $rp($rincianTotals['sisa_efektif']) }}</p>
                            </div>
                            <div>
                                <span class="text-neutral-500">Cadangan {{ $persenCadangan }}%</span>
                                <p class="mt-0.5 tabular-angka font-semibold text-neutral-900 dark:text-neutral-100">{{ $rp($rincianTotals['dana_cadangan']) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </section>
    @endif

    @if ($posOptions->isNotEmpty())
        @include('transaksi._quick_spend_modal')
    @endif

    @include('partials._pendapatan_modal')
@endsection