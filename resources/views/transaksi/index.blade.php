@extends('layouts.app')

@section('title', 'Riwayat Transaksi — ' . $periodeLabel)

@php
    $rp = static function (float|int|string $value): string {
        $num = (float) $value;
        $decimals = fmod(abs($num), 1.0) > 0.001 ? 2 : 0;

        return ($num < 0 ? '-Rp ' : 'Rp ') . number_format(abs($num), $decimals, ',', '.');
    };

    $hasActiveFilter = $tglMulai !== '' || $tglSelesai !== '' || $selectedKategori !== '' || $selectedPosId !== null || $search !== '';
    $basePeriodParams = [
        'tahun' => $selectedTahun,
        'bulan' => $selectedBulan,
        'cadangan' => $persenCadangan,
    ];

    $pdfParams = [
        'tahun' => $selectedTahun,
        'bulan' => $selectedBulan,
        'cadangan' => $persenCadangan,
        'kategori' => $selectedKategori,
        'pos_id' => $selectedPosId,
        'tgl_mulai' => $tglMulai,
        'tgl_selesai' => $tglSelesai,
        'q' => $search,
    ];
@endphp

@section('content')
    {{-- Header Halaman --}}
    <header class="flex flex-col xl:flex-row xl:items-end justify-between gap-4 pb-5 border-b border-neutral-200 dark:border-neutral-800">
        <div>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Dashboard / <span class="text-neutral-800 dark:text-neutral-200 font-medium">Riwayat Transaksi</span>
                <span class="mx-1.5 text-neutral-300 dark:text-neutral-700">&bull;</span>
                <span class="font-medium text-forest dark:text-lime-accent">{{ $periodeLabel }}</span>
            </p>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-neutral-900 dark:text-neutral-100">
                Riwayat Pengeluaran Harian
            </h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Pemilih Periode Bulan & Tahun --}}
            <form method="GET" action="{{ route('transaksi.index') }}" class="inline-flex items-center gap-2">
                <input type="hidden" name="cadangan" value="{{ $persenCadangan }}">

                <label for="trx-bulan" class="sr-only">Pilih Bulan</label>
                <select
                    id="trx-bulan"
                    name="bulan"
                    onchange="this.form.submit()"
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-800 text-neutral-800 dark:text-neutral-200 focus:outline-none focus:border-forest dark:focus:border-lime-accent cursor-pointer"
                >
                    <option value="all" @selected($selectedBulan === 'all')>Semua Bulan</option>
                    @foreach ($bulanOptions as $kodeBulan => $namaBulan)
                        <option value="{{ $kodeBulan }}" @selected($selectedBulan === $kodeBulan)>{{ $namaBulan }}</option>
                    @endforeach
                </select>

                <label for="trx-tahun" class="sr-only">Pilih Tahun</label>
                <select
                    id="trx-tahun"
                    name="tahun"
                    onchange="this.form.submit()"
                    class="px-3 py-1.5 rounded-xl text-xs font-mono font-semibold bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-800 text-neutral-800 dark:text-neutral-200 focus:outline-none focus:border-forest dark:focus:border-lime-accent cursor-pointer"
                >
                    @foreach ($tahunOptions as $thn)
                        <option value="{{ $thn }}" @selected($selectedTahun === $thn)>{{ $thn }}</option>
                    @endforeach
                </select>
            </form>

            @if ($posOptions->isNotEmpty())
                <x-export-pdf-button :params="$pdfParams" />

                <button
                    type="button"
                    @click="$dispatch('open-quick-spend', { locked: false })"
                    class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-xl text-xs font-semibold bg-forest text-white hover:bg-forest-light transition cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14" />
                        <path d="M5 12h14" />
                    </svg>
                    <span>Catat Pengeluaran</span>
                </button>
            @endif
        </div>
    </header>

    {{-- Ringkasan 3 Metrik Editorial --}}
    <section aria-label="Ringkasan pengeluaran harian" class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        {{-- Kartu 1: Total Tercatat (Editorial Forest Signature Card) --}}
        <article class="relative overflow-hidden rounded-2xl bg-forest text-white p-5 sm:p-6 flex flex-col justify-between ring-1 ring-inset ring-white/10 shadow-sm">
            {{-- Ornamen Geometris Subtil (DNA Visual Halaman Login & Dasbor) --}}
            <div class="pointer-events-none select-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="hidden sm:block absolute right-8 -top-6 w-32 h-20 rounded-xl border border-white/[0.07] bg-white/[0.02] -rotate-6"></div>
                <div class="absolute -right-8 -bottom-10 w-36 h-36 rounded-full bg-lime-accent/[0.11]"></div>
                <div class="absolute right-1 -bottom-14 w-28 h-28 rounded-full border border-lime-accent/20"></div>
            </div>

            <div class="relative z-10 flex items-center justify-between gap-2">
                <div class="inline-flex items-center gap-2 min-w-0">
                    <span class="w-4 h-3 rounded-[3px] bg-lime-accent/90 shrink-0" aria-hidden="true"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-white/75 truncate">
                        Total Tercatat
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="inline-flex items-center" aria-hidden="true">
                        <span class="w-3 h-3 rounded-full bg-lime-accent/90"></span>
                        <span class="-ml-1 w-3 h-3 rounded-full bg-white/30"></span>
                    </span>
                    <span class="px-2 py-0.5 rounded-md bg-white/10 border border-white/15 backdrop-blur-xs text-[10px] font-medium text-white/95">
                        {{ $hasActiveFilter ? 'Terfilter' : 'Periode Aktif' }}
                    </span>
                </div>
            </div>

            <p class="relative z-10 mt-3 text-2xl sm:text-[26px] font-bold tracking-tight tabular-angka text-lime-accent">
                {{ $rp($summary['total_nominal']) }}
            </p>

            <p class="relative z-10 mt-3 pt-2.5 border-t border-white/12 text-[11px] text-white/70 truncate">
                {{ $hasActiveFilter ? 'Akumulasi sesuai kriteria filter aktif' : 'Total pengeluaran tercatat pada ' . $periodeLabel }}
            </p>
        </article>

        {{-- Kartu 2: Jumlah Transaksi --}}
        <article class="rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 p-5 sm:p-6 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-neutral-500 dark:text-neutral-400">
                    Jumlah Transaksi
                </p>
                <span class="w-8 h-8 rounded-xl bg-forest/8 dark:bg-lime-accent/12 text-forest dark:text-lime-accent flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z" />
                        <path d="M8 7h8" />
                        <path d="M8 11h8" />
                        <path d="M8 15h5" />
                    </svg>
                </span>
            </div>

            <p class="mt-2 text-2xl sm:text-[26px] font-bold tracking-tight tabular-angka text-neutral-900 dark:text-neutral-100">
                {{ $summary['jumlah_transaksi'] }}
                <span class="text-sm font-medium text-neutral-400 dark:text-neutral-500">kali</span>
            </p>

            <p class="mt-3 pt-2.5 border-t border-neutral-100 dark:border-neutral-800/80 text-[11px] text-neutral-500 dark:text-neutral-400 truncate">
                {{ $hasActiveFilter ? 'Cocok dengan filter pencarian saat ini' : 'Frekuensi catatan keluar pada ' . $periodeLabel }}
            </p>
        </article>

        {{-- Kartu 3: Rata-Rata per Transaksi --}}
        <article class="rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 p-5 sm:p-6 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-neutral-500 dark:text-neutral-400">
                    Rata-Rata per Transaksi
                </p>
                <span class="w-8 h-8 rounded-xl bg-forest/8 dark:bg-lime-accent/12 text-forest dark:text-lime-accent flex items-center justify-center shrink-0" aria-hidden="true">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3v18h18" />
                        <path d="m19 9-5 5-4-4-3 3" />
                    </svg>
                </span>
            </div>

            <p class="mt-2 text-2xl sm:text-[26px] font-bold tracking-tight tabular-angka text-neutral-900 dark:text-neutral-100">
                {{ $rp($summary['rata_rata']) }}
            </p>

            <p class="mt-3 pt-2.5 border-t border-neutral-100 dark:border-neutral-800/80 text-[11px] text-neutral-500 dark:text-neutral-400 truncate">
                {{ $summary['jumlah_transaksi'] > 0 ? 'Rata-rata nominal per catatan pengeluaran' : 'Belum ada catatan untuk dihitung' }}
            </p>
        </article>
    </section>

    {{-- Filter Bar Lengkap (Rentang Tanggal, Kategori, Pos, Pencarian) --}}
    <form
        method="GET"
        action="{{ route('transaksi.index') }}"
        class="mt-5 bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 rounded-2xl p-4 space-y-3"
    >
        <input type="hidden" name="tahun" value="{{ $selectedTahun }}">
        <input type="hidden" name="bulan" value="{{ $selectedBulan }}">
        <input type="hidden" name="cadangan" value="{{ $persenCadangan }}">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-3">
                <label for="f-q" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                    Cari Catatan / Pos
                </label>
                <input
                    id="f-q"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Contoh: kopi, POK-02..."
                    class="w-full px-3.5 py-2 rounded-xl text-sm bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                >
            </div>

            <div class="lg:col-span-2">
                <label for="f-kategori" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                    Kategori
                </label>
                <select
                    id="f-kategori"
                    name="kategori"
                    class="w-full px-3 py-2 rounded-xl text-sm bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                >
                    <option value="">Semua</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat->value }}" @selected($selectedKategori === $kat->value)>
                            {{ $kat->prefixKode() }} — {{ $kat->value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="f-pos" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                    Pos Spesifik
                </label>
                <select
                    id="f-pos"
                    name="pos_id"
                    class="w-full px-3 py-2 rounded-xl text-sm bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                >
                    <option value="">Semua Pos</option>
                    @foreach ($posOptions as $p)
                        <option value="{{ $p->id }}" @selected($selectedPosId === $p->id)>
                            {{ $p->kode }} — {{ $p->nama_pos }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="f-tgl-mulai" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                    Dari Tanggal
                </label>
                <input
                    id="f-tgl-mulai"
                    type="date"
                    name="tgl_mulai"
                    value="{{ $tglMulai }}"
                    class="w-full px-3 py-2 rounded-xl text-sm font-mono bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                >
            </div>

            <div class="lg:col-span-2">
                <label for="f-tgl-selesai" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1.5">
                    Sampai Tanggal
                </label>
                <input
                    id="f-tgl-selesai"
                    type="date"
                    name="tgl_selesai"
                    value="{{ $tglSelesai }}"
                    class="w-full px-3 py-2 rounded-xl text-sm font-mono bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                >
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-1">
            @if ($hasActiveFilter)
                <a
                    href="{{ route('transaksi.index', $basePeriodParams) }}"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition"
                >
                    Reset Filter
                </a>
            @endif
            <button
                type="submit"
                class="px-4 py-2 rounded-xl text-xs font-semibold bg-forest text-white hover:bg-forest-light transition cursor-pointer"
            >
                Terapkan Filter
            </button>
        </div>
    </form>

    {{-- Tabel Riwayat Transaksi --}}
    <section class="mt-5">
        @if ($posOptions->isEmpty())
            <div class="bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 rounded-2xl p-8 text-center">
                <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">
                    Belum ada pos pengeluaran pada {{ $periodeLabel }}.
                </p>
                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                    Buat pos pengeluaran terlebih dahulu sebelum mencatat transaksi harian.
                </p>
                <a
                    href="{{ route('pos.create', ['periode' => $activePeriode ?? now()->format('Y-m')]) }}"
                    class="mt-4 inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold bg-forest text-white hover:bg-forest-light transition"
                >
                    Tambah Pos Pertama
                </a>
            </div>
        @elseif ($transaksiList->isEmpty())
            <div class="bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 rounded-2xl p-8 text-center">
                <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">
                    {{ $hasActiveFilter ? 'Tidak ada transaksi yang cocok dengan filter.' : 'Belum ada transaksi cepat tercatat pada periode ini.' }}
                </p>
                <div class="mt-4 flex items-center justify-center gap-3">
                    @if ($hasActiveFilter)
                        <a
                            href="{{ route('transaksi.index', $basePeriodParams) }}"
                            class="px-4 py-2 rounded-xl text-xs font-semibold border border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition"
                        >
                            Tampilkan Semua
                        </a>
                    @endif
                    <button
                        type="button"
                        @click="$dispatch('open-quick-spend', { locked: false })"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-forest text-white hover:bg-forest-light transition cursor-pointer"
                    >
                        Catat Pengeluaran Sekarang
                    </button>
                </div>
            </div>
        @else
            <div class="bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-neutral-200 dark:border-neutral-800 bg-surface-light/80 dark:bg-surface-dark/50 text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-500 dark:text-neutral-400">
                                <th scope="col" class="py-3.5 px-4">Tanggal</th>
                                <th scope="col" class="py-3.5 px-4">Pos Pengeluaran</th>
                                <th scope="col" class="py-3.5 px-4">Catatan</th>
                                <th scope="col" class="py-3.5 px-4">Metode</th>
                                <th scope="col" class="py-3.5 px-4 text-right">Nominal</th>
                                <th scope="col" class="py-3.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800/80">
                            @foreach ($transaksiList as $trx)
                                @php
                                    $pos = $trx->posUangSaku;
                                @endphp
                                <tr class="hover:bg-surface-light/80 dark:hover:bg-white/[0.02] transition-colors">
                                    <td class="py-3.5 px-4 font-mono text-xs text-neutral-700 dark:text-neutral-300 whitespace-nowrap">
                                        {{ $trx->tanggal->format('d/m/Y') }}
                                    </td>
                                    <td class="py-3.5 px-4 min-w-[200px]">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 font-mono text-[11px] font-semibold text-neutral-700 dark:text-neutral-300">
                                                {{ $pos->kode }}
                                            </span>
                                            <span class="font-semibold text-neutral-900 dark:text-neutral-100">
                                                {{ $pos->nama_pos }}
                                            </span>
                                        </div>
                                        <p class="mt-0.5 flex items-center gap-1.5 text-xs text-neutral-500 dark:text-neutral-400">
                                            <span class="w-2 h-2 rounded-[2px] shrink-0" style="background-color: {{ $pos->kategori->warnaGrafik() }}"></span>
                                            <span>{{ $pos->kategori->value }}</span>
                                        </p>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-neutral-600 dark:text-neutral-400 max-w-[260px]">
                                        {{ $trx->catatan ?: '—' }}
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">
                                            {{ $trx->metode_bayar->value }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-angka font-semibold text-neutral-900 dark:text-neutral-100 whitespace-nowrap">
                                        {{ $rp($trx->nominal) }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="$dispatch('open-delete-modal', {
                                                url: @js(route('transaksi.destroy', $trx->id)),
                                                label: @js($rp($trx->nominal) . ' (' . $pos->kode . ')'),
                                                title: 'Hapus Transaksi Ini?',
                                                description: 'akan dihapus dan nilai terpakai serta frekuensi pos otomatis dikurangi.',
                                                confirmText: 'Ya, Hapus Transaksi'
                                            })"
                                            class="p-1.5 rounded-lg text-neutral-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-500/10 transition cursor-pointer"
                                            aria-label="Hapus transaksi {{ $pos->kode }}"
                                            title="Hapus transaksi"
                                        >
                                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18" />
                                                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-neutral-200 dark:border-neutral-700 bg-surface-light/90 dark:bg-surface-dark/70 font-semibold text-sm">
                                <td colspan="4" class="py-3.5 px-4 text-neutral-900 dark:text-neutral-100">
                                    Total Pengeluaran Tercatat ({{ $summary['jumlah_transaksi'] }} transaksi)
                                </td>
                                <td class="py-3.5 px-4 text-right tabular-angka whitespace-nowrap text-forest dark:text-lime-accent">
                                    {{ $rp($summary['total_nominal']) }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif
    </section>

    @if ($posOptions->isNotEmpty())
        @include('transaksi._quick_spend_modal')
    @endif
@endsection