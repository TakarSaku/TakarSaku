<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\KategoriPos;
use App\Enums\MetodeBayar;
use App\Http\Requests\StorePosUangSakuRequest;
use App\Http\Requests\UpdatePosUangSakuRequest;
use App\Models\PosUangSaku;
use App\Models\User;
use App\Services\BudgetEvaluatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PosUangSakuController extends Controller
{
    public function __construct(
        private readonly BudgetEvaluatorService $evaluator,
    ) {}

    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $periode = $this->evaluator->normalizePeriode($request->query('periode'));

        return view('pos.create', [
            'activePeriode' => $periode,
            'nextCodesByCategory' => $this->evaluator->nextCodesByCategory($user, $periode),
            'ringkasanAktif' => $this->buildActiveSummary($user, $periode),
            'kategoriList' => KategoriPos::cases(),
            'metodeList' => MetodeBayar::cases(),
            'bulanOptions' => BudgetEvaluatorService::BULAN_LABELS,
            'tahunOptions' => $this->buildYearOptions($periode),
        ]);
    }

    public function store(StorePosUangSakuRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validated();
        $periode = (string) $validated['periode'];
        $kategori = KategoriPos::from((string) $validated['kategori']);

        $pos = DB::transaction(function () use ($user, $validated, $periode, $kategori): PosUangSaku {
            $generatedCode = $this->evaluator->generateNextCode(
                user: $user,
                periode: $periode,
                kategori: $kategori,
                lock: true,
            );

            return $user->posUangSaku()->create([
                ...$validated,
                'kode' => $generatedCode,
            ]);
        });

        [$tahun, $bulan] = explode('-', $pos->periode);

        return redirect()
            ->route('dashboard', ['tab' => 'rincian', 'tahun' => $tahun, 'bulan' => $bulan])
            ->with('status', "Pos {$pos->kode} ({$pos->nama_pos}) berhasil ditambahkan.");
    }

    public function edit(Request $request, PosUangSaku $pos): View
    {
        Gate::authorize('update', $pos);

        /** @var User $user */
        $user = $request->user();

        return view('pos.edit', [
            'pos' => $pos,
            'activePeriode' => $pos->periode,
            'nextCodesByCategory' => $this->evaluator->nextCodesByCategory($user, $pos->periode, $pos->id),
            'ringkasanAktif' => $this->buildActiveSummary($user, $pos->periode),
            'kategoriList' => KategoriPos::cases(),
            'metodeList' => MetodeBayar::cases(),
            'bulanOptions' => BudgetEvaluatorService::BULAN_LABELS,
            'tahunOptions' => $this->buildYearOptions($pos->periode),
        ]);
    }

    public function update(UpdatePosUangSakuRequest $request, PosUangSaku $pos): RedirectResponse
    {
        Gate::authorize('update', $pos);

        /** @var User $user */
        $user = $request->user();

        $validated = $request->validated();
        $newPeriode = (string) $validated['periode'];
        $newKategori = KategoriPos::from((string) $validated['kategori']);

        $kodeChanged = false;
        $oldKode = $pos->kode;

        DB::transaction(function () use ($user, $pos, $validated, $newPeriode, $newKategori, &$kodeChanged): void {
            $payload = $validated;

            // Jika kategori atau periode berubah, generate kode baru agar selalu konsisten
            if ($pos->kategori !== $newKategori || $pos->periode !== $newPeriode) {
                $payload['kode'] = $this->evaluator->generateNextCode(
                    user: $user,
                    periode: $newPeriode,
                    kategori: $newKategori,
                    ignoreId: $pos->id,
                    lock: true,
                );
                $kodeChanged = true;
            }

            $pos->update($payload);
        });

        [$tahun, $bulan] = explode('-', $pos->periode);

        $message = $kodeChanged
            ? "Pos {$oldKode} diperbarui menjadi {$pos->kode} ({$pos->nama_pos})."
            : "Pos {$pos->kode} ({$pos->nama_pos}) berhasil diperbarui.";

        return redirect()
            ->route('dashboard', ['tab' => 'rincian', 'tahun' => $tahun, 'bulan' => $bulan])
            ->with('status', $message);
    }

    public function destroy(PosUangSaku $pos): RedirectResponse
    {
        Gate::authorize('delete', $pos);

        $label = "{$pos->kode} ({$pos->nama_pos})";
        [$tahun, $bulan] = explode('-', $pos->periode);

        $pos->delete();

        return redirect()
            ->route('dashboard', ['tab' => 'rincian', 'tahun' => $tahun, 'bulan' => $bulan])
            ->with('status', "Pos {$label} berhasil dihapus.");
    }

    public function copyPrevious(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_periode' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $targetPeriode = $validated['target_periode'];
        $sourceLabel = $this->evaluator->formatPeriodeLabel($this->evaluator->previousPeriode($targetPeriode));
        $targetLabel = $this->evaluator->formatPeriodeLabel($targetPeriode);

        $copied = $this->evaluator->copyFromPreviousPeriode($user, $targetPeriode);

        [$tahun, $bulan] = explode('-', $targetPeriode);

        if ($copied === 0) {
            return redirect()
                ->route('dashboard', ['tab' => 'rincian', 'tahun' => $tahun, 'bulan' => $bulan])
                ->with('status', "Tidak ada pos baru yang dapat disalin dari {$sourceLabel}.");
        }

        return redirect()
            ->route('dashboard', ['tab' => 'rincian', 'tahun' => $tahun, 'bulan' => $bulan])
            ->with('status', "{$copied} pos dari {$sourceLabel} berhasil disalin ke {$targetLabel} dengan realisasi awal Rp 0.");
    }

    /**
     * @return array<string, mixed>
     */
    private function buildActiveSummary(User $user, string $periode): array
    {
        $items = $user->posUangSaku()
            ->where('periode', $periode)
            ->get();

        $pendapatan = $user->pendapatanBulanan()
            ->where('periode', $periode)
            ->first();

        $totalJatah = round((float) $items->sum('jatah_anggaran'), 2);
        $pendapatanNominal = $pendapatan !== null ? round((float) $pendapatan->nominal, 2) : null;

        return [
            'periode' => $periode,
            'periode_label' => $this->evaluator->formatPeriodeLabel($periode),
            'jumlah_pos' => $items->count(),
            'total_jatah' => $totalJatah,
            'total_terpakai' => round((float) $items->sum('terpakai'), 2),
            'pendapatan_nominal' => $pendapatanNominal,
            'pendapatan_catatan' => $pendapatan?->catatan,
            'sisa_belum_dialokasikan' => $pendapatanNominal !== null
                ? round($pendapatanNominal - $totalJatah, 2)
                : null,
        ];
    }

    /**
     * @return list<int>
     */
    private function buildYearOptions(string $periode): array
    {
        $selectedYear = (int) substr($periode, 0, 4);
        $currentYear = now()->year;
        $years = array_values(array_unique(array_merge(
            $this->evaluator->buildYearRange($currentYear - 1, $currentYear + 1),
            [$selectedYear],
        )));
        rsort($years);

        return $years;
    }
}