<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StorePendapatanBulananRequest;
use App\Models\PendapatanBulanan;
use App\Models\User;
use App\Services\BudgetEvaluatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PendapatanBulananController extends Controller
{
    public function __construct(
        private readonly BudgetEvaluatorService $evaluator,
    ) {}

    public function upsert(StorePendapatanBulananRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $periode = (string) $validated['periode'];
        $nominal = round((float) $validated['nominal'], 2);
        $catatan = isset($validated['catatan']) && $validated['catatan'] !== ''
            ? (string) $validated['catatan']
            : null;

        DB::transaction(function () use ($user, $periode, $nominal, $catatan): void {
            $user->pendapatanBulanan()->updateOrCreate(
                ['periode' => $periode],
                [
                    'nominal' => $nominal,
                    'catatan' => $catatan,
                ]
            );
        });

        $periodeLabel = $this->evaluator->formatPeriodeLabel($periode);
        $nominalText = 'Rp ' . number_format($nominal, 0, ',', '.');

        return back()->with(
            'status',
            "Pendapatan {$periodeLabel} sebesar {$nominalText} berhasil disimpan."
        );
    }

    public function destroy(PendapatanBulanan $pendapatan): RedirectResponse
    {
        Gate::authorize('delete', $pendapatan);

        $periodeLabel = $this->evaluator->formatPeriodeLabel($pendapatan->periode);
        $pendapatan->delete();

        return back()->with(
            'status',
            "Plafon pendapatan {$periodeLabel} berhasil dihapus."
        );
    }
}