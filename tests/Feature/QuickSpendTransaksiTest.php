<?php

declare(strict_types=1);

use App\Enums\KategoriPos;
use App\Models\TransaksiPos;
use App\Models\User;
use App\Services\QuickSpendService;

it('mencatat pengeluaran cepat secara atomik dan mengembalikan nilai saat dihapus', function (): void {
    $user = User::factory()->create();

    $pos = $user->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'POK-01',
        'nama_pos' => 'Makan Harian',
        'kategori' => KategoriPos::KebutuhanPokok,
        'jatah_anggaran' => 900000,
        'terpakai' => 100000,
        'frekuensi_transaksi' => 4,
        'metode_bayar' => ['Tunai'],
    ]);

    // Catat pengeluaran cepat Rp 25.000 dengan QRIS
    $this->actingAs($user)
        ->from(route('dashboard'))
        ->post(route('transaksi.store'), [
            'pos_uang_saku_id' => $pos->id,
            'tanggal' => '2026-12-09',
            'nominal' => 25000,
            'metode_bayar' => 'QRIS',
            'catatan' => 'Makan siang kantin',
        ])
        ->assertRedirect(route('dashboard'));

    $pos->refresh();
    $trx = TransaksiPos::first();

    expect($trx)->not->toBeNull()
        ->and((float) $pos->terpakai)->toBe(125000.0)
        ->and($pos->frekuensi_transaksi)->toBe(5)
        ->and($pos->metode_bayar)->toContain('Tunai', 'QRIS');

    // Hapus transaksi -> terpakai dan frekuensi otomatis berkurang kembali
    $this->actingAs($user)
        ->from(route('transaksi.index'))
        ->delete(route('transaksi.destroy', $trx))
        ->assertRedirect(route('transaksi.index'));

    $pos->refresh();

    expect(TransaksiPos::count())->toBe(0)
        ->and((float) $pos->terpakai)->toBe(100000.0)
        ->and($pos->frekuensi_transaksi)->toBe(4);
});

it('menolak pencatatan transaksi dengan tanggal di luar periode pos', function (): void {
    $user = User::factory()->create();

    $pos = $user->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'POK-01',
        'nama_pos' => 'Makan Harian',
        'kategori' => KategoriPos::KebutuhanPokok,
        'jatah_anggaran' => 900000,
        'terpakai' => 0,
        'frekuensi_transaksi' => 0,
        'metode_bayar' => ['QRIS'],
    ]);

    $this->actingAs($user)
        ->post(route('transaksi.store'), [
            'pos_uang_saku_id' => $pos->id,
            'tanggal' => '2027-01-05',
            'nominal' => 15000,
            'metode_bayar' => 'QRIS',
        ])
        ->assertSessionHasErrors('tanggal', null, 'quickSpend');

    expect(TransaksiPos::count())->toBe(0);
});

it('mencegah pengguna lain mencatat atau menghapus transaksi milik orang lain (anti-IDOR)', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $posA = $userA->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'AKD-01',
        'nama_pos' => 'Praktikum',
        'kategori' => KategoriPos::Akademik,
        'jatah_anggaran' => 250000,
        'terpakai' => 0,
        'frekuensi_transaksi' => 0,
        'metode_bayar' => ['Transfer Bank'],
    ]);

    // User B mencoba menyuntikkan transaksi ke pos milik User A
    $this->actingAs($userB)
        ->post(route('transaksi.store'), [
            'pos_uang_saku_id' => $posA->id,
            'tanggal' => '2026-12-09',
            'nominal' => 50000,
            'metode_bayar' => 'QRIS',
        ])
        ->assertSessionHasErrors('pos_uang_saku_id', null, 'quickSpend');

    // User A mencatat transaksi sah, lalu User B mencoba menghapusnya
    $trxA = app(QuickSpendService::class)->record($userA, $posA, [
        'tanggal' => '2026-12-09',
        'nominal' => 50000,
        'metode_bayar' => 'Transfer Bank',
        'catatan' => 'Beli sensor',
    ]);

    $this->actingAs($userB)
        ->delete(route('transaksi.destroy', $trxA))
        ->assertForbidden();

    expect($trxA->fresh())->not->toBeNull();
});

it('menyaring halaman riwayat transaksi berdasarkan rentang tanggal', function (): void {
    $user = User::factory()->create();

    $pos = $user->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'POK-01',
        'nama_pos' => 'Makan Harian',
        'kategori' => KategoriPos::KebutuhanPokok,
        'jatah_anggaran' => 900000,
        'terpakai' => 0,
        'frekuensi_transaksi' => 0,
        'metode_bayar' => ['QRIS'],
    ]);

    $svc = app(QuickSpendService::class);
    $svc->record($user, $pos, ['tanggal' => '2026-12-02', 'nominal' => 20000, 'metode_bayar' => 'QRIS', 'catatan' => 'Sarapan awal bulan']);
    $svc->record($user, $pos, ['tanggal' => '2026-12-10', 'nominal' => 35000, 'metode_bayar' => 'QRIS', 'catatan' => 'Makan tengah bulan']);

    $response = $this->actingAs($user)->get(route('transaksi.index', [
        'tahun' => 2026,
        'bulan' => '12',
        'tgl_mulai' => '2026-12-01',
        'tgl_selesai' => '2026-12-05',
    ]));

    $response->assertOk()
        ->assertSee('Sarapan awal bulan')
        ->assertDontSee('Makan tengah bulan');
});