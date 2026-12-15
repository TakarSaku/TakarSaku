<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\KategoriPos;
use App\Models\PosUangSaku;
use App\Models\User;
use Illuminate\Http\Request;

class ReportFilterService
{
    public function __construct(
        private readonly BudgetEvaluatorService $evaluator,
    ) {}

    /**
     * Membangun seluruh paket data laporan PDF sesuai parameter filter aktif milik user.
     *
     * @return array<string, mixed>
     */
    public function buildReportData(User $user, Request $request): array
    {
        // 1. Normalisasi filter periode & simulasi cadangan
        $selectedTahun = $this->evaluator->normalizeYear($request->query('tahun'));
        $selectedBulan = $this->evaluator->normalizeMonth($request->query('bulan'), allowAll: true);
        $isAnnualView = $selectedBulan === 'all';
        $activePeriode = $isAnnualView ? null : sprintf('%04d-%s', $selectedTahun, $selectedBulan);

        $periodeLabel = $isAnnualView
            ? "Sepanjang Tahun {$selectedTahun}"
            : $this->evaluator->formatPeriodeLabel((string) $activePeriode);

        $persenCadangan = $this->evaluator->normalizeReservePercent($request->query('cadangan'));

        // 2. Normalisasi filter opsional (kategori, pos, rentang tanggal, pencarian)
        $selectedKategori = trim((string) $request->query('kategori', ''));
        if (! in_array($selectedKategori, KategoriPos::values(), true)) {
            $selectedKategori = '';
        }

        $search = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $requestedPosId = is_numeric($request->query('pos_id')) ? (int) $request->query('pos_id') : null;

        $tglMulai = $this->sanitizeDate($request->query('tgl_mulai'));
        $tglSelesai = $this->sanitizeDate($request->query('tgl_selesai'));
        if ($tglMulai !== '' && $tglSelesai !== '' && $tglMulai > $tglSelesai) {
            [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
        }

        // 3. Ambil seluruh pos milik user pada periode terpilih (Lapis 1 Anti-IDOR)
        $posBaseQuery = $user->posUangSaku();
        if ($isAnnualView) {
            $posBaseQuery->where('periode', 'like', "{$selectedTahun}-%");
        } else {
            $posBaseQuery->where('periode', $activePeriode);
        }

        $periodPosModels = $this->evaluator->sortModels($posBaseQuery->get());

        // Pastikan pos_id yang diminta benar-benar milik user pada periode aktif
        /** @var PosUangSaku|null $selectedPos */
        $selectedPos = $requestedPosId !== null
            ? $periodPosModels->firstWhere('id', $requestedPosId)
            : null;
        $selectedPosId = $selectedPos?->id;

        // 4. Query riwayat transaksi ter-scope per user + eager load pos (bebas N+1)
        $trxQuery = $user->transaksiPos()
            ->with('posUangSaku')
            ->whereHas('posUangSaku', function ($q) use ($isAnnualView, $selectedTahun, $activePeriode, $selectedKategori): void {
                if ($isAnnualView) {
                    $q->where('periode', 'like', "{$selectedTahun}-%");
                } else {
                    $q->where('periode', $activePeriode);
                }

                if ($selectedKategori !== '') {
                    $q->where('kategori', $selectedKategori);
                }
            });

        if ($selectedPosId !== null) {
            $trxQuery->where('pos_uang_saku_id', $selectedPosId);
        }

        if ($tglMulai !== '') {
            $trxQuery->whereDate('tanggal', '>=', $tglMulai);
        }

        if ($tglSelesai !== '') {
            $trxQuery->whereDate('tanggal', '<=', $tglSelesai);
        }

        if ($search !== '') {
            $trxQuery->where(function ($q) use ($search): void {
                $like = '%' . $search . '%';
                $q->where('catatan', 'like', $like)
                    ->orWhereHas('posUangSaku', function ($pq) use ($like): void {
                        $pq->where('kode', 'like', $like)
                            ->orWhere('nama_pos', 'like', $like);
                    });
            });
        }

        $transaksiList = $trxQuery
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $matchedTrxPosIds = $transaksiList->pluck('pos_uang_saku_id')->unique()->all();

        // 5. Filter pos untuk tabel Rincian & Ringkasan sesuai filter aktif
        $filteredPosModels = $periodPosModels->filter(function (PosUangSaku $pos) use (
            $selectedKategori,
            $selectedPosId,
            $search,
            $matchedTrxPosIds,
        ): bool {
            if ($selectedKategori !== '' && $pos->kategori->value !== $selectedKategori) {
                return false;
            }

            if ($selectedPosId !== null && $pos->id !== $selectedPosId) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $matchPos = str_contains(mb_strtolower($pos->kode), $needle)
                    || str_contains(mb_strtolower($pos->nama_pos), $needle);
                $matchViaTrx = in_array($pos->id, $matchedTrxPosIds, true);

                return $matchPos || $matchViaTrx;
            }

            return true;
        })->values();

        $summary = $this->evaluator->buildDashboardSummary($filteredPosModels, $persenCadangan);
        $rincianItems = $this->evaluator->evaluateCollection($filteredPosModels, $persenCadangan);

        // Hitung ringkasan plafon pendapatan pada periode terpilih
        $totalPendapatan = null;
        if ($isAnnualView) {
            $pendapatanTahunan = $user->pendapatanBulanan()
                ->where('periode', 'like', "{$selectedTahun}-%")
                ->get();
            if ($pendapatanTahunan->isNotEmpty()) {
                $totalPendapatan = round((float) $pendapatanTahunan->sum('nominal'), 2);
            }
        } else {
            $pendapatanBulan = $user->pendapatanBulanan()
                ->where('periode', $activePeriode)
                ->first();
            if ($pendapatanBulan !== null) {
                $totalPendapatan = round((float) $pendapatanBulan->nominal, 2);
            }
        }

        $pendapatanSummary = $this->evaluator->evaluateIncomeAllocation(
            totalPendapatan: $totalPendapatan,
            totalJatah: round((float) $periodPosModels->sum('jatah_anggaran'), 2),
        );

        // Jika filter kategori/pos/pencarian aktif, hanya tampilkan kategori yang relevan di tabel rekap
        $hasNarrowingFilter = $selectedKategori !== '' || $selectedPosId !== null || $search !== '';
        $kategoriStats = $hasNarrowingFilter
            ? array_values(array_filter($summary['kategori_stats'], fn (array $s): bool => $s['jumlah_pos'] > 0))
            : $summary['kategori_stats'];

        $totalTransaksiNominal = round((float) $transaksiList->sum('nominal'), 2);
        $jumlahTransaksi = $transaksiList->count();

        // 6. Susun metadata Filter Aktif untuk dicetak di header PDF
        $rentangTanggalLabel = match (true) {
            $tglMulai !== '' && $tglSelesai !== '' && $tglMulai === $tglSelesai => $this->formatDateId($tglMulai),
            $tglMulai !== '' && $tglSelesai !== '' => $this->formatDateId($tglMulai) . ' s.d. ' . $this->formatDateId($tglSelesai),
            $tglMulai !== '' => 'Mulai ' . $this->formatDateId($tglMulai),
            $tglSelesai !== '' => 'Sampai ' . $this->formatDateId($tglSelesai),
            default => 'Seluruh tanggal pada periode',
        };

        $filenameSlug = $isAnnualView
            ? "{$selectedTahun}-tahunan"
            : (string) $activePeriode;

        if ($tglMulai !== '' || $tglSelesai !== '') {
            $filenameSlug .= '-terfilter';
        }

        return [
            'user' => $user,
            'generatedAt' => now(),
            'filename' => "takarsaku-laporan-{$filenameSlug}.pdf",
            'isAnnualView' => $isAnnualView,
            'periodeLabel' => $periodeLabel,
            'persenCadangan' => $persenCadangan,
            'hasDateFilter' => $tglMulai !== '' || $tglSelesai !== '',
            'filters' => [
                'periode' => $periodeLabel,
                'cadangan' => "{$persenCadangan}%",
                'kategori' => $selectedKategori !== '' ? $selectedKategori : 'Semua Kategori',
                'pos' => $selectedPos !== null ? "{$selectedPos->kode} — {$selectedPos->nama_pos}" : 'Semua Pos',
                'rentang_tanggal' => $rentangTanggalLabel,
                'pencarian' => $search !== '' ? $search : null,
            ],
            'totals' => $summary['totals'],
            'pendapatan' => $pendapatanSummary,
            'kategoriStats' => $kategoriStats,
            'rincianItems' => $rincianItems,
            'transaksiList' => $transaksiList,
            'transaksiSummary' => [
                'total_nominal' => $totalTransaksiNominal,
                'jumlah' => $jumlahTransaksi,
                'rata_rata' => $jumlahTransaksi > 0 ? round($totalTransaksiNominal / $jumlahTransaksi, 2) : 0.0,
            ],
        ];
    }

    private function sanitizeDate(mixed $input): string
    {
        $raw = trim((string) $input);

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $raw) !== 1) {
            return '';
        }

        [$y, $m, $d] = array_map('intval', explode('-', $raw));

        return checkdate($m, $d, $y) ? $raw : '';
    }

    private function formatDateId(string $isoDate): string
    {
        [$y, $m, $d] = explode('-', $isoDate);

        return "{$d}/{$m}/{$y}";
    }
}