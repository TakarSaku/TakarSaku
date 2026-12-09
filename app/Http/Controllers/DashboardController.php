<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\KategoriPos;
use App\Enums\MetodeBayar;
use App\Models\User;
use App\Services\BudgetEvaluatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly BudgetEvaluatorService $evaluator,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $selectedTahun = $this->evaluator->normalizeYear($request->query('tahun'));
        $selectedBulan = $this->evaluator->normalizeMonth($request->query('bulan'), allowAll: true);
        $isAnnualView = $selectedBulan === 'all';
        $activePeriode = $isAnnualView ? null : sprintf('%04d-%s', $selectedTahun, $selectedBulan);

        $periodeLabel = $isAnnualView
            ? "Sepanjang Tahun {$selectedTahun}"
            : $this->evaluator->formatPeriodeLabel((string) $activePeriode);

        $persenCadangan = $this->evaluator->normalizeReservePercent($request->query('cadangan'));
        $search = trim((string) $request->query('q', ''));
        $selectedKategori = trim((string) $request->query('kategori', ''));

        if (! in_array($selectedKategori, KategoriPos::values(), true)) {
            $selectedKategori = '';
        }

        $requestedTab = (string) $request->query('tab', '');
        $activeTab = match (true) {
            in_array($requestedTab, ['ringkasan', 'rincian'], true) => $requestedTab,
            $search !== '' || $selectedKategori !== '' => 'rincian',
            default => 'ringkasan',
        };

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

        $query = $user->posUangSaku();
        if ($isAnnualView) {
            $query->where('periode', 'like', "{$selectedTahun}-%");
        } else {
            $query->where('periode', $activePeriode);
        }

        $allItems = $this->evaluator->sortModels($query->get());

        $previousPeriodInfo = null;
        if (! $isAnnualView && $activePeriode !== null) {
            $prevPeriode = $this->evaluator->previousPeriode($activePeriode);
            $prevCount = $user->posUangSaku()->where('periode', $prevPeriode)->count();
            if ($prevCount > 0) {
                $previousPeriodInfo = [
                    'periode' => $prevPeriode,
                    'label' => $this->evaluator->formatPeriodeLabel($prevPeriode),
                    'count' => $prevCount,
                ];
            }
        }

        $summary = $this->evaluator->buildDashboardSummary($allItems, $persenCadangan);

        $filteredModels = $allItems->filter(function ($pos) use ($search, $selectedKategori): bool {
            if ($selectedKategori !== '' && $pos->kategori->value !== $selectedKategori) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);

                return str_contains(mb_strtolower($pos->kode), $needle)
                    || str_contains(mb_strtolower($pos->nama_pos), $needle);
            }

            return true;
        })->values();

        $rincianItems = $this->evaluator->evaluateCollection($filteredModels, $persenCadangan);
        $rincianTotals = $this->evaluator->calculateTotals($rincianItems, $persenCadangan);

        return view('dashboard', [
            'activeTab' => $activeTab,
            'selectedTahun' => $selectedTahun,
            'selectedBulan' => $selectedBulan,
            'isAnnualView' => $isAnnualView,
            'activePeriode' => $activePeriode,
            'periodeLabel' => $periodeLabel,
            'tahunOptions' => $tahunOptions,
            'bulanOptions' => BudgetEvaluatorService::BULAN_LABELS,
            'previousPeriodInfo' => $previousPeriodInfo,
            'persenCadangan' => $persenCadangan,
            'reserveOptions' => BudgetEvaluatorService::VALID_RESERVE_PERCENTS,
            'search' => $search,
            'selectedKategori' => $selectedKategori,
            'kategoriList' => KategoriPos::cases(),
            'metodeList' => MetodeBayar::cases(),
            'posOptions' => $allItems,
            'summary' => $summary,
            'rincianItems' => $rincianItems,
            'rincianTotals' => $rincianTotals,
            'hasAnyPos' => $allItems->isNotEmpty(),
        ]);
    }
}