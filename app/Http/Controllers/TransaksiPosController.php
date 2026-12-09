<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\KategoriPos;
use App\Enums\MetodeBayar;
use App\Http\Requests\StoreTransaksiPosRequest;
use App\Models\PosUangSaku;
use App\Models\TransaksiPos;
use App\Models\User;
use App\Services\BudgetEvaluatorService;
use App\Services\QuickSpendService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransaksiPosController extends Controller
{
    public function __construct(
        private readonly BudgetEvaluatorService $evaluator,
        private readonly QuickSpendService $quickSpend,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        // Filter periode Tahun & Bulan ('01'..'12' atau 'all')
        $selectedTahun = $this->evaluator->normalizeYear($request->query('tahun'));
        $selectedBulan = $this->evaluator->normalizeMonth($request->query('bulan'), allowAll: true);
        $isAnnualView = $selectedBulan === 'all';
        $activePeriode = $isAnnualView ? null : sprintf('%04d-%s', $selectedTahun, $selectedBulan);

        $periodeLabel = $isAnnualView
            ? "Sepanjang Tahun {$selectedTahun}"
            : $this->evaluator->formatPeriodeLabel((string) $activePeriode);

        // Filter rentang tanggal opsional (YYYY-MM-DD)
        $tglMulai = $this->sanitizeDate($request->query('tgl_mulai'));
        $tglSelesai = $this->sanitizeDate($request->query('tgl_selesai'));

        if ($tglMulai !== '' && $tglSelesai !== '' && $tglMulai > $tglSelesai) {
            [$tglMulai, $tglSelesai] = [$tglSelesai, $tglMulai];
        }

        // Filter kategori, pos spesifik, dan pencarian teks
        $selectedKategori = trim((string) $request->query('kategori', ''));
        if (! in_array($selectedKategori, KategoriPos::values(), true)) {
            $selectedKategori = '';
        }

        $selectedPosId = is_numeric($request->query('pos_id')) ? (int) $request->query('pos_id') : null;
        $search = trim((string) $request->query('q', ''));
        $persenCadangan = $this->evaluator->normalizeReservePercent($request->query('cadangan'));

        // Opsi tahun (agnostik MySQL/SQLite)
        $userYears = $user->posUangSaku()
            ->pluck('periode')
            ->map(fn (string $p): int => (int) substr($p, 0, 4))
            ->unique()
            ->all();

        $currentYear = now()->year;
        $tahunOptions = array_values(array_unique(array_merge(
            [$currentYear - 1, $currentYear, $currentYear + 1, $selectedTahun],
            $userYears,
        )));
        rsort($tahunOptions);

        // Daftar pos pada periode aktif (untuk filter dropdown & modal Catat Cepat)
        $posQuery = $user->posUangSaku();
        if ($isAnnualView) {
            $posQuery->where('periode', 'like', "{$selectedTahun}-%");
        } else {
            $posQuery->where('periode', $activePeriode);
        }
        $posOptions = $this->evaluator->sortModels($posQuery->get());

        // Pastikan pos_id yang dipilih memang ada di daftar pos user periode ini
        if ($selectedPosId !== null && ! $posOptions->contains('id', $selectedPosId)) {
            $selectedPosId = null;
        }

        // Query transaksi ter-scope per user + eager load posUangSaku (bebas N+1)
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

        $totalNominal = round((float) $transaksiList->sum('nominal'), 2);
        $jumlahTransaksi = $transaksiList->count();
        $rataRata = $jumlahTransaksi > 0 ? round($totalNominal / $jumlahTransaksi, 2) : 0.0;

        return view('transaksi.index', [
            'selectedTahun' => $selectedTahun,
            'selectedBulan' => $selectedBulan,
            'isAnnualView' => $isAnnualView,
            'activePeriode' => $activePeriode,
            'periodeLabel' => $periodeLabel,
            'tahunOptions' => $tahunOptions,
            'bulanOptions' => BudgetEvaluatorService::BULAN_LABELS,
            'persenCadangan' => $persenCadangan,
            'tglMulai' => $tglMulai,
            'tglSelesai' => $tglSelesai,
            'selectedKategori' => $selectedKategori,
            'selectedPosId' => $selectedPosId,
            'search' => $search,
            'kategoriList' => KategoriPos::cases(),
            'metodeList' => MetodeBayar::cases(),
            'posOptions' => $posOptions,
            'transaksiList' => $transaksiList,
            'summary' => [
                'total_nominal' => $totalNominal,
                'jumlah_transaksi' => $jumlahTransaksi,
                'rata_rata' => $rataRata,
            ],
        ]);
    }

    public function store(StoreTransaksiPosRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        /** @var PosUangSaku $pos */
        $pos = $user->posUangSaku()->findOrFail((int) $validated['pos_uang_saku_id']);
        Gate::authorize('update', $pos);

        $transaksi = $this->quickSpend->record($user, $pos, $validated);
        $nominalText = 'Rp ' . number_format((float) $transaksi->nominal, 0, ',', '.');

        return back()->with(
            'status',
            "Pengeluaran {$nominalText} pada {$pos->kode} ({$pos->nama_pos}) berhasil dicatat."
        );
    }

    public function destroy(TransaksiPos $transaksi): RedirectResponse
    {
        Gate::authorize('delete', $transaksi);

        $posKode = $transaksi->posUangSaku?->kode ?? 'Pos';
        $nominalText = 'Rp ' . number_format((float) $transaksi->nominal, 0, ',', '.');

        $this->quickSpend->delete($transaksi);

        return back()->with(
            'status',
            "Transaksi {$nominalText} pada {$posKode} dihapus dan realisasi pos telah disesuaikan."
        );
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
}