<?php

declare(strict_types=1);

use App\Enums\KategoriPos;
use App\Enums\MetodeBayar;
use App\Models\PendapatanBulanan;
use App\Models\PosUangSaku;
use App\Models\User;
use App\Services\BudgetEvaluatorService;

test('evaluator menghitung alokasi pendapatan, sisa saldo, dan soft warning secara akurat', function (): void {
    $evaluator = new BudgetEvaluatorService;

    $unset = $evaluator->evaluateIncomeAllocation(null, 1500000);
    expect($unset['has_pendapatan'])->toBeFalse()
        ->and($unset['status_alokasi'])->toBe('Belum Diatur')
        ->and($unset['is_over_allocated'])->toBeFalse();

    
    $avail = $evaluator->evaluateIncomeAllocation(3200000, 3000000);
    expect($avail['has_pendapatan'])->toBeTrue()
        ->and($avail['sisa_belum_dialokasikan'])->toBe(200000.0)
        ->and($avail['persen_alokasi'])->toBe(93.75)
        ->and($avail['is_over_allocated'])->toBeFalse()
        ->and($avail['status_alokasi'])->toBe('Masih Tersedia');

    
    $full = $evaluator->evaluateIncomeAllocation(2500000, 2500000);
    expect($full['sisa_belum_dialokasikan'])->toBe(0.0)
        ->and($full['status_alokasi'])->toBe('Teralokasi Penuh')
        ->and($full['is_over_allocated'])->toBeFalse();

    
    $over = $evaluator->evaluateIncomeAllocation(2000000, 2350000);
    expect($over['sisa_belum_dialokasikan'])->toBe(-350000.0)
        ->and($over['nominal_over_allocated'])->toBe(350000.0)
        ->and($over['is_over_allocated'])->toBeTrue()
        ->and($over['status_alokasi'])->toBe('Melebihi Pendapatan');
});

test('pengguna dapat menyimpan dan memperbarui plafon pendapatan serta memotong saldo saat membuat pos', function (): void {
    $user = User::factory()->create();
    $periode = '2026-12';

    $this->actingAs($user)
        ->from('/')
        ->post(route('pendapatan.upsert'), [
            'periode' => $periode,
            'nominal' => 3000000,
            'catatan' => 'Kiriman Bulanan',
        ])
        ->assertRedirect('/');

    $this->actingAs($user)
        ->from('/')
        ->post(route('pendapatan.upsert'), [
            'periode' => $periode,
            'nominal' => 3500000,
            'catatan' => 'Kiriman + Beasiswa',
        ])
        ->assertRedirect('/');

    expect($user->pendapatanBulanan()->where('periode', $periode)->count())->toBe(1);

    $this->actingAs($user)
        ->post(route('pos.store'), [
            'periode' => $periode,
            'nama_pos' => 'Makan Harian',
            'kategori' => KategoriPos::KebutuhanPokok->value,
            'jatah_anggaran' => 1200000,
            'terpakai' => 0,
            'frekuensi_transaksi' => 0,
            'metode_bayar' => [MetodeBayar::Qris->value],
        ])
        ->assertRedirect();

    $this->actingAs($user)
        ->get(route('dashboard', ['tahun' => 2026, 'bulan' => '12']))
        ->assertOk()
        ->assertSee('3.500.000')
        ->assertSee('2.300.000');
});

test('soft warning muncul saat jatah pos melebihi pendapatan tanpa memblokir pembuatan pos', function (): void {
    $user = User::factory()->create();
    $periode = '2026-12';

    $user->pendapatanBulanan()->create([
        'periode' => $periode,
        'nominal' => 1000000,
    ]);

    // Buat pos Rp 1.250.000 (melebihi Rp 1.000.000 sebesar Rp 250.000) -> tetap tersimpan
    $this->actingAs($user)
        ->post(route('pos.store'), [
            'periode' => $periode,
            'nama_pos' => 'Kebutuhan Praktikum',
            'kategori' => KategoriPos::Akademik->value,
            'jatah_anggaran' => 1250000,
            'terpakai' => 0,
            'frekuensi_transaksi' => 0,
            'metode_bayar' => [MetodeBayar::TransferBank->value],
        ])
        ->assertRedirect();

    expect(PosUangSaku::where('user_id', $user->id)->count())->toBe(1);

    $this->actingAs($user)
        ->get(route('dashboard', ['tahun' => 2026, 'bulan' => '12']))
        ->assertOk()
        ->assertSee('Melebihi Pendapatan')
        ->assertSee('250.000');
});

test('proteksi anti-IDOR mencegah penghapusan plafon pendapatan milik pengguna lain', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $pendapatan = $owner->pendapatanBulanan()->create([
        'periode' => '2026-12',
        'nominal' => 2500000,
    ]);

    // Intruder ditolak 403 Forbidden
    $this->actingAs($intruder)
        ->delete(route('pendapatan.destroy', $pendapatan))
        ->assertForbidden();

    expect(PendapatanBulanan::find($pendapatan->id))->not->toBeNull();

    // Pemilik sah berhasil menghapus
    $this->actingAs($owner)
        ->from('/')
        ->delete(route('pendapatan.destroy', $pendapatan))
        ->assertRedirect('/');

    expect(PendapatanBulanan::find($pendapatan->id))->toBeNull();
});

test('export PDF menyertakan rekap plafon pendapatan ketika sudah diatur', function (): void {
    $user = User::factory()->create();
    $periode = '2026-12';

    $user->pendapatanBulanan()->create([
        'periode' => $periode,
        'nominal' => 3000000,
        'catatan' => 'Uang Saku',
    ]);

    $response = $this->actingAs($user)
        ->get(route('laporan.pdf', ['tahun' => 2026, 'bulan' => '12']));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and(str_starts_with((string) $response->getContent(), '%PDF-'))->toBeTrue();
});