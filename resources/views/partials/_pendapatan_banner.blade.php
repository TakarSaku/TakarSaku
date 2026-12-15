@php
    $hasPendapatan = (bool) ($pendapatanSummary['has_pendapatan'] ?? false);
    $totalPendapatan = (float) ($pendapatanSummary['total_pendapatan'] ?? 0);
    $totalJatahPlan = (float) ($pendapatanSummary['total_jatah'] ?? 0);
    $sisaBelumAlokasi = (float) ($pendapatanSummary['sisa_belum_dialokasikan'] ?? 0);
    $persenAlokasi = (float) ($pendapatanSummary['persen_alokasi'] ?? 0);
    $isOverAllocated = (bool) ($pendapatanSummary['is_over_allocated'] ?? false);
    $nominalOver = (float) ($pendapatanSummary['nominal_over_allocated'] ?? 0);
    $statusAlokasi = (string) ($pendapatanSummary['status_alokasi'] ?? 'Belum Diatur');
    $barWidth = $hasPendapatan ? min(100, max(0, $persenAlokasi)) : 0;
@endphp

<section aria-labelledby="judul-plafon-pendapatan"
    class="rounded-2xl border border-stone-200/90 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-md bg-forest/10 px-2.5 py-0.5 text-xs font-semibold text-forest dark:bg-lime-accent/15 dark:text-lime-accent">
                    Plafon Pendapatan &bull; {{ $periodeLabel }}
                </span>

                @if (! $hasPendapatan)
                    <span class="inline-flex items-center rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-medium text-stone-600 dark:bg-zinc-800 dark:text-zinc-300">
                        Belum Diatur
                    </span>
                @elseif ($isOverAllocated)
                    <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700 dark:bg-rose-950/70 dark:text-rose-300">
                        Melebihi Pendapatan (+Rp {{ number_format($nominalOver, 0, ',', '.') }})
                    </span>
                @elseif (abs($sisaBelumAlokasi) < 0.01)
                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300">
                        Teralokasi Penuh (100%)
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300">
                        {{ $statusAlokasi }} ({{ number_format($persenAlokasi, 1, ',', '.') }}%)
                    </span>
                @endif
            </div>

            <h2 id="judul-plafon-pendapatan" class="text-base font-bold text-stone-900 dark:text-zinc-100">
                @if ($hasPendapatan)
                    Saldo Pendapatan:
                    <span class="tabular-angka text-forest dark:text-lime-accent">
                        Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                    </span>
                @else
                    Atur Plafon Pendapatan untuk Mengontrol Alokasi Pos
                @endif
            </h2>

            @if ($hasPendapatan)
                <p class="text-xs text-stone-600 dark:text-zinc-400">
                    Total Jatah Pos:
                    <strong class="tabular-angka text-stone-900 dark:text-zinc-100">Rp {{ number_format($totalJatahPlan, 0, ',', '.') }}</strong>
                    &bull;
                    @if ($isOverAllocated)
                        <span class="font-semibold text-rose-600 dark:text-rose-400">
                            Defisit Perencanaan: -Rp {{ number_format($nominalOver, 0, ',', '.') }}
                        </span>
                    @else
                        <span class="font-semibold text-emerald-700 dark:text-emerald-400">
                            Sisa Belum Dialokasikan: Rp {{ number_format($sisaBelumAlokasi, 0, ',', '.') }}
                        </span>
                    @endif
                    @if (! $isAnnualView && $pendapatanRecord?->catatan)
                        &bull; <span class="italic">{{ $pendapatanRecord->catatan }}</span>
                    @endif
                </p>
            @else
                <p class="text-xs text-stone-600 dark:text-zinc-400">
                    @if ($isAnnualView)
                        Belum ada catatan pendapatan bulanan sepanjang tahun {{ $selectedTahun }}. Pilih salah satu bulan untuk mulai mengisi plafon.
                    @else
                        Masukkan uang saku atau pemasukan {{ $periodeLabel }} agar setiap pos yang dibuat otomatis memotong sisa saldo pendapatan.
                    @endif
                </p>
            @endif
        </div>

        @if (! $isAnnualView)
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                    @click="$dispatch('open-pendapatan-modal')"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-forest px-3.5 py-2 text-xs font-semibold text-lime-accent shadow-xs transition hover:bg-forest/90 focus:outline-none focus:ring-2 focus:ring-forest/40 dark:bg-lime-accent dark:text-forest dark:hover:bg-lime-accent/90">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>{{ $hasPendapatan ? 'Ubah Pendapatan' : 'Atur Pendapatan' }}</span>
                </button>

                @if ($hasPendapatan && $pendapatanRecord !== null)
                    <button type="button"
                        @click="$dispatch('open-delete-modal', {
                            url: @js(route('pendapatan.destroy', $pendapatanRecord)),
                            title: 'Hapus Plafon Pendapatan?',
                            label: @js('Plafon Pendapatan ' . $periodeLabel . ' (Rp ' . number_format($totalPendapatan, 0, ',', '.') . ')'),
                            description: 'Pos pengeluaran dan transaksi harian pada bulan ini tidak akan terhapus, hanya batas plafon pendapatannya yang dilepas.'
                        })"
                        class="inline-flex items-center rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs font-medium text-stone-700 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:border-rose-800 dark:hover:bg-rose-950/50 dark:hover:text-rose-300">
                        Hapus Plafon
                    </button>
                @endif
            </div>
        @endif
    </div>

    @if ($hasPendapatan)
        <div class="mt-3.5">
            <div class="h-2 w-full overflow-hidden rounded-full bg-stone-100 dark:bg-zinc-800" role="progressbar"
                aria-valuenow="{{ min(100, (int) round($persenAlokasi)) }}" aria-valuemin="0" aria-valuemax="100"
                aria-label="Persentase alokasi pendapatan">
                <div class="h-full rounded-full transition-all duration-300 {{ $isOverAllocated ? 'bg-rose-500' : 'bg-forest dark:bg-lime-accent' }}"
                    style="width: {{ $barWidth }}%;"></div>
            </div>
        </div>
    @endif
</section>