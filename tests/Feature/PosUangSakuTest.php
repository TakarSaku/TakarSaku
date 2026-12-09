<?php

declare(strict_types=1);

use App\Enums\KategoriPos;
use App\Models\User;

it('mengenerate kode otomatis sesuai prefix kategori dan memisahkan penomoran per periode', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('pos.store'), [
        'periode' => '2026-12',
        'nama_pos' => 'Sewa Kos',
        'kategori' => KategoriPos::KebutuhanPokok->value,
        'jatah_anggaran' => 850000,
        'terpakai' => 850000,
        'frekuensi_transaksi' => 1,
        'metode_bayar' => ['Transfer Bank'],
    ])->assertRedirect(route('dashboard', ['tab' => 'rincian', 'tahun' => '2026', 'bulan' => '12']));

    $this->actingAs($user)->post(route('pos.store'), [
        'periode' => '2026-12',
        'nama_pos' => 'Makan Harian',
        'kategori' => KategoriPos::KebutuhanPokok->value,
        'jatah_anggaran' => 900000,
        'terpakai' => 100000,
        'frekuensi_transaksi' => 4,
        'metode_bayar' => ['QRIS', 'Tunai'],
    ])->assertRedirect();

    $this->actingAs($user)->post(route('pos.store'), [
        'periode' => '2026-12',
        'nama_pos' => 'Modul Praktikum',
        'kategori' => KategoriPos::Akademik->value,
        'jatah_anggaran' => 250000,
        'terpakai' => 50000,
        'frekuensi_transaksi' => 1,
        'metode_bayar' => ['QRIS'],
    ])->assertRedirect();

    // Periode baru memulai nomor urut kategori dari 01 lagi
    $this->actingAs($user)->post(route('pos.store'), [
        'periode' => '2027-01',
        'nama_pos' => 'Sewa Kos Januari',
        'kategori' => KategoriPos::KebutuhanPokok->value,
        'jatah_anggaran' => 850000,
        'terpakai' => 0,
        'frekuensi_transaksi' => 0,
        'metode_bayar' => ['Transfer Bank'],
    ])->assertRedirect();

    $codesDes = $user->posUangSaku()->where('periode', '2026-12')->pluck('kode')->all();
    $codesJan = $user->posUangSaku()->where('periode', '2027-01')->pluck('kode')->all();

    expect($codesDes)->toEqualCanonicalizing(['POK-01', 'POK-02', 'AKD-01'])
        ->and($codesJan)->toBe(['POK-01']);
});

it('memperbarui kode otomatis saat kategori diubah pada halaman edit', function (): void {
    $user = User::factory()->create();

    $pos = $user->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'AKD-01',
        'nama_pos' => 'Kuota Riset',
        'kategori' => KategoriPos::Akademik,
        'jatah_anggaran' => 150000,
        'terpakai' => 50000,
        'frekuensi_transaksi' => 1,
        'metode_bayar' => ['E-Wallet'],
    ]);

    $this->actingAs($user)->put(route('pos.update', $pos), [
        'periode' => '2026-12',
        'nama_pos' => 'Kuota Internet',
        'kategori' => KategoriPos::Penunjang->value,
        'jatah_anggaran' => 150000,
        'terpakai' => 50000,
        'frekuensi_transaksi' => 1,
        'metode_bayar' => ['E-Wallet'],
    ])->assertRedirect();

    expect($pos->fresh()->kode)->toBe('PNJ-01')
        ->and($pos->fresh()->kategori)->toBe(KategoriPos::Penunjang);
});

it('menyalin struktur pos dari bulan sebelumnya dengan realisasi 0 secara idempoten', function (): void {
    $user = User::factory()->create();

    $user->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'POK-01',
        'nama_pos' => 'Makan Harian',
        'kategori' => KategoriPos::KebutuhanPokok,
        'jatah_anggaran' => 900000,
        'terpakai' => 810000,
        'frekuensi_transaksi' => 40,
        'metode_bayar' => ['QRIS'],
    ]);

    $this->actingAs($user)
        ->post(route('pos.copy-previous'), ['target_periode' => '2027-01'])
        ->assertRedirect(route('dashboard', ['tab' => 'rincian', 'tahun' => '2027', 'bulan' => '01']));

    // Panggilan kedua tidak boleh menggandakan pos yang sudah tersalin
    $this->actingAs($user)
        ->post(route('pos.copy-previous'), ['target_periode' => '2027-01'])
        ->assertRedirect();

    $janItems = $user->posUangSaku()->where('periode', '2027-01')->get();

    expect($janItems)->toHaveCount(1)
        ->and($janItems->first()->kode)->toBe('POK-01')
        ->and((float) $janItems->first()->jatah_anggaran)->toBe(900000.0)
        ->and((float) $janItems->first()->terpakai)->toBe(0.0)
        ->and($janItems->first()->frekuensi_transaksi)->toBe(0);
});

it('menolak input CRUD yang tidak valid', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('pos.store'), [
        'periode' => '2026-99',
        'nama_pos' => 'AB',
        'kategori' => 'Kategori Palsu',
        'jatah_anggaran' => 0,
        'terpakai' => -100,
        'frekuensi_transaksi' => -1,
        'metode_bayar' => [],
    ])->assertSessionHasErrors([
        'periode',
        'nama_pos',
        'kategori',
        'jatah_anggaran',
        'terpakai',
        'frekuensi_transaksi',
        'metode_bayar',
    ]);
});

it('memblokir akses lintas pengguna (anti-IDOR) dengan 403 Forbidden pada edit, update, dan delete', function (): void {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $posMilikA = $userA->posUangSaku()->create([
        'periode' => '2026-12',
        'kode' => 'GYH-01',
        'nama_pos' => 'Kopi Pribadi A',
        'kategori' => KategoriPos::GayaHidup,
        'jatah_anggaran' => 150000,
        'terpakai' => 50000,
        'frekuensi_transaksi' => 2,
        'metode_bayar' => ['QRIS'],
    ]);

    $this->actingAs($userB)
        ->get(route('pos.edit', $posMilikA))
        ->assertForbidden();

    $this->actingAs($userB)
        ->put(route('pos.update', $posMilikA), [
            'periode' => '2026-12',
            'nama_pos' => 'Dibajak User B',
            'kategori' => KategoriPos::GayaHidup->value,
            'jatah_anggaran' => 150000,
            'terpakai' => 0,
            'frekuensi_transaksi' => 0,
            'metode_bayar' => ['Tunai'],
        ])
        ->assertForbidden();

    $this->actingAs($userB)
        ->delete(route('pos.destroy', $posMilikA))
        ->assertForbidden();

    expect($posMilikA->fresh()->nama_pos)->toBe('Kopi Pribadi A');
});