<?php

declare(strict_types=1);

use App\Enums\KategoriPos;
use App\Models\User;
use App\Services\QuickSpendService;
use App\Services\ReportFilterService;
use Illuminate\Http\Request;

it('menghasilkan file PDF valid untuk mode download bulanan maupun stream tahunan', function (): void {
    $user = User::factory()->create();

    $pos = $user->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'POK-01',
        'nama_pos' => 'Sewa Kos',
        'kategori' => KategoriPos::KebutuhanPokok,
        'jatah_anggaran' => 850000,
        'terpakai' => 850000,
        'frekuensi_transaksi' => 1,
        'metode_bayar' => ['Transfer Bank'],
    ]);

    app(QuickSpendService::class)->record($user, $pos, [
        'tanggal' => '2026-12-01',
        'nominal' => 50000,
        'metode_bayar' => 'Transfer Bank',
        'catatan' => 'Biaya kebersihan',
    ]);

    $downloadResponse = $this->actingAs($user)->get(route('laporan.pdf', [
        'tahun' => 2026,
        'bulan' => '12',
        'cadangan' => 10,
        'mode' => 'download',
    ]));

    $downloadResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect((string) $downloadResponse->headers->get('content-disposition'))
        ->toContain('takarsaku-laporan-2026-12.pdf')
        ->and(substr((string) $downloadResponse->getContent(), 0, 5))
        ->toBe('%PDF-');

    $annualResponse = $this->actingAs($user)->get(route('laporan.pdf', [
        'tahun' => 2026,
        'bulan' => 'all',
        'mode' => 'stream',
    ]));

    $annualResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect((string) $annualResponse->headers->get('content-disposition'))
        ->toContain('takarsaku-laporan-2026-tahunan.pdf');
});

it('menerapkan filter kategori dan rentang tanggal secara akurat serta mengabaikan pos_id milik user lain', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $pokA = $userA->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'POK-01',
        'nama_pos' => 'Makan',
        'kategori' => KategoriPos::KebutuhanPokok,
        'jatah_anggaran' => 900000,
        'terpakai' => 0,
        'frekuensi_transaksi' => 0,
        'metode_bayar' => ['QRIS'],
    ]);

    $gyhA = $userA->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'GYH-01',
        'nama_pos' => 'Kopi',
        'kategori' => KategoriPos::GayaHidup,
        'jatah_anggaran' => 150000,
        'terpakai' => 0,
        'frekuensi_transaksi' => 0,
        'metode_bayar' => ['QRIS'],
    ]);

    $posMilikB = $userB->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'POK-01',
        'nama_pos' => 'Rahasia User B',
        'kategori' => KategoriPos::KebutuhanPokok,
        'jatah_anggaran' => 500000,
        'terpakai' => 100000,
        'frekuensi_transaksi' => 1,
        'metode_bayar' => ['Tunai'],
    ]);

    $qs = app(QuickSpendService::class);
    $qs->record($userA, $pokA, ['tanggal' => '2026-12-03', 'nominal' => 25000, 'metode_bayar' => 'QRIS', 'catatan' => 'Warteg']);
    $qs->record($userA, $pokA, ['tanggal' => '2026-12-12', 'nominal' => 30000, 'metode_bayar' => 'QRIS', 'catatan' => 'Ayam geprek']);
    $qs->record($userA, $gyhA, ['tanggal' => '2026-12-04', 'nominal' => 28000, 'metode_bayar' => 'QRIS', 'catatan' => 'Latte']);

    $request = Request::create('/laporan/pdf', 'GET', [
        'tahun' => '2026',
        'bulan' => '12',
        'cadangan' => '15',
        'kategori' => KategoriPos::KebutuhanPokok->value,
        'pos_id' => (string) $posMilikB->id, // IDOR attempt: harus diabaikan
        'tgl_mulai' => '2026-12-01',
        'tgl_selesai' => '2026-12-05',
    ]);

    $report = app(ReportFilterService::class)->buildReportData($userA, $request);

    expect($report['rincianItems'])->toHaveCount(1)
        ->and($report['rincianItems']->first()['kode'])->toBe('POK-01')
        ->and($report['filters']['pos'])->toBe('Semua Pos')
        ->and($report['filters']['cadangan'])->toBe('15%')
        ->and($report['transaksiList'])->toHaveCount(1)
        ->and((float) $report['transaksiSummary']['total_nominal'])->toBe(25000.0);
});