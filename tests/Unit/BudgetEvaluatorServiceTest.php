<?php

declare(strict_types=1);

use App\Enums\KategoriPos;
use App\Enums\StatusSerapan;
use App\Models\PosUangSaku;
use App\Services\BudgetEvaluatorService;
use Illuminate\Support\Collection;

beforeEach(function (): void {
    $this->service = new BudgetEvaluatorService();
});

it('menghitung dana cadangan, sisa kotor, sisa efektif, serapan, dan level dengan akurat', function (): void {
    $pos = new PosUangSaku([
        'periode' => '2026-12',
        'kode' => 'POK-02',
        'nama_pos' => 'Makan Harian',
        'kategori' => KategoriPos::KebutuhanPokok,
        'jatah_anggaran' => 900000,
        'terpakai' => 810000,
        'frekuensi_transaksi' => 45,
        'metode_bayar' => ['Tunai', 'QRIS'],
    ]);

    $hasil = $this->service->evaluateItem($pos, 5);

    expect($hasil['dana_cadangan'])->toBe(45000.0)
        ->and($hasil['sisa_kotor'])->toBe(90000.0)
        ->and($hasil['sisa_efektif'])->toBe(45000.0)
        ->and($hasil['persen_serapan'])->toBe(90.0)
        ->and($hasil['status'])->toBe(StatusSerapan::Waspada)
        ->and($hasil['level_serapan'])->toBe(5)
        ->and($hasil['prioritas'])->toBe(1);
});

it('menentukan batas status Aman, Waspada, dan Overbudget secara presisi', function (float $persen, StatusSerapan $expected): void {
    expect($this->service->resolveStatus($persen))->toBe($expected);
})->with([
    'nol persen' => [0.0, StatusSerapan::Aman],
    'tepat bawah waspada' => [79.99, StatusSerapan::Aman],
    'tepat batas waspada' => [80.0, StatusSerapan::Waspada],
    'tepat seratus persen' => [100.0, StatusSerapan::Waspada],
    'melebihi seratus persen' => [100.01, StatusSerapan::Overbudget],
]);

it('menghasilkan Batas Aman pada cadangan 5% dan Defisit Cadangan pada 15% untuk skenario 3 juta', function (): void {
    $items = collect([
        new PosUangSaku([
            'periode' => '2026-12',
            'kode' => 'POK-01',
            'nama_pos' => 'Kebutuhan Pokok',
            'kategori' => KategoriPos::KebutuhanPokok,
            'jatah_anggaran' => 2000000,
            'terpakai' => 1760000,
            'frekuensi_transaksi' => 10,
            'metode_bayar' => ['QRIS'],
        ]),
        new PosUangSaku([
            'periode' => '2026-12',
            'kode' => 'AKD-01',
            'nama_pos' => 'Praktikum',
            'kategori' => KategoriPos::Akademik,
            'jatah_anggaran' => 1000000,
            'terpakai' => 900000,
            'frekuensi_transaksi' => 5,
            'metode_bayar' => ['Transfer Bank'],
        ]),
    ]);

    $summary5 = $this->service->buildDashboardSummary($items, 5);
    $summary15 = $this->service->buildDashboardSummary($items, 15);

    expect($summary5['totals']['sisa_kotor'])->toBe(340000.0)
        ->and($summary5['totals']['sisa_efektif'])->toBe(190000.0)
        ->and($summary5['totals']['status_efektif'])->toBe('Batas Aman')
        ->and($summary5['totals']['is_defisit_cadangan'])->toBeFalse()
        ->and($summary15['totals']['dana_cadangan'])->toBe(450000.0)
        ->and($summary15['totals']['sisa_efektif'])->toBe(-110000.0)
        ->and($summary15['totals']['status_efektif'])->toBe('Defisit Cadangan')
        ->and($summary15['totals']['is_defisit_cadangan'])->toBeTrue();
});

it('menangani koleksi kosong (empty state) tanpa division by zero', function (): void {
    $summary = $this->service->buildDashboardSummary(new Collection(), 10);

    expect($summary['totals']['jumlah_pos'])->toBe(0)
        ->and($summary['totals']['persen_serapan'])->toBe(0.0)
        ->and($summary['totals']['sisa_efektif'])->toBe(0.0)
        ->and($summary['donat_gradient'])->toBe('conic-gradient(#d4d4d4 0% 100%)')
        ->and($summary['perlu_perhatian'])->toBe([]);
});

it('menormalisasi whitelist persentase cadangan dan menghitung periode sebelumnya lintas tahun', function (): void {
    expect($this->service->normalizeReservePercent(15))->toBe(15)
        ->and($this->service->normalizeReservePercent(99))->toBe(5)
        ->and($this->service->normalizeReservePercent('abc'))->toBe(5)
        ->and($this->service->previousPeriode('2027-01'))->toBe('2026-12')
        ->and($this->service->formatPeriodeLabel('2026-12'))->toBe('Desember 2026');
});