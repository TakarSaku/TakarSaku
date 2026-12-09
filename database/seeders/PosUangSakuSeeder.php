<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\KategoriPos;
use App\Enums\MetodeBayar;
use App\Models\TransaksiPos;
use App\Models\User;
use Illuminate\Database\Seeder;

class PosUangSakuSeeder extends Seeder
{
    public function run(): void
    {
        $demoUser = User::firstOrCreate(
            ['email' => 'demo@takarsaku.test'],
            [
                'name' => 'Mahasiswa Demo',
                'password' => 'password123',
                'theme_preference' => 'light',
            ]
        );

        $periodeAktif = now()->format('Y-m');

        // Total Jatah Anggaran: Rp 3.000.000 | Total Terpakai: Rp 2.660.000
        $posAwal = [
            [
                'kode' => 'POK-01',
                'nama_pos' => 'Sewa Kos Bulanan',
                'kategori' => KategoriPos::KebutuhanPokok,
                'jatah_anggaran' => 850000,
                'terpakai' => 850000,
                'frekuensi_transaksi' => 1,
                'metode_bayar' => [MetodeBayar::TransferBank->value],
            ],
            [
                'kode' => 'POK-02',
                'nama_pos' => 'Makan Harian & Air Galon',
                'kategori' => KategoriPos::KebutuhanPokok,
                'jatah_anggaran' => 900000,
                'terpakai' => 810000,
                'frekuensi_transaksi' => 45,
                'metode_bayar' => [MetodeBayar::Tunai->value, MetodeBayar::Qris->value],
            ],
            [
                'kode' => 'POK-03',
                'nama_pos' => 'Listrik & Kebutuhan Kamar',
                'kategori' => KategoriPos::KebutuhanPokok,
                'jatah_anggaran' => 150000,
                'terpakai' => 125000,
                'frekuensi_transaksi' => 2,
                'metode_bayar' => [MetodeBayar::EWallet->value, MetodeBayar::Qris->value],
            ],
            [
                'kode' => 'AKD-01',
                'nama_pos' => 'Buku, Fotokopi & Print Tugas',
                'kategori' => KategoriPos::Akademik,
                'jatah_anggaran' => 200000,
                'terpakai' => 140000,
                'frekuensi_transaksi' => 6,
                'metode_bayar' => [MetodeBayar::Tunai->value, MetodeBayar::Qris->value],
            ],
            [
                'kode' => 'AKD-02',
                'nama_pos' => 'Komponen Praktikum & Proyek',
                'kategori' => KategoriPos::Akademik,
                'jatah_anggaran' => 250000,
                'terpakai' => 280000,
                'frekuensi_transaksi' => 4,
                'metode_bayar' => [MetodeBayar::TransferBank->value, MetodeBayar::EWallet->value],
            ],
            [
                'kode' => 'PNJ-01',
                'nama_pos' => 'Kuota Internet & Wi-Fi',
                'kategori' => KategoriPos::Penunjang,
                'jatah_anggaran' => 150000,
                'terpakai' => 150000,
                'frekuensi_transaksi' => 1,
                'metode_bayar' => [MetodeBayar::EWallet->value],
            ],
            [
                'kode' => 'PNJ-02',
                'nama_pos' => 'Transportasi & Bensin',
                'kategori' => KategoriPos::Penunjang,
                'jatah_anggaran' => 150000,
                'terpakai' => 110000,
                'frekuensi_transaksi' => 8,
                'metode_bayar' => [MetodeBayar::Tunai->value, MetodeBayar::Qris->value],
            ],
            [
                'kode' => 'PNJ-03',
                'nama_pos' => 'Laundry & Kebersihan Diri',
                'kategori' => KategoriPos::Penunjang,
                'jatah_anggaran' => 100000,
                'terpakai' => 65000,
                'frekuensi_transaksi' => 4,
                'metode_bayar' => [MetodeBayar::Tunai->value],
            ],
            [
                'kode' => 'GYH-01',
                'nama_pos' => 'Kopi & Nongkrong',
                'kategori' => KategoriPos::GayaHidup,
                'jatah_anggaran' => 150000,
                'terpakai' => 95000,
                'frekuensi_transaksi' => 5,
                'metode_bayar' => [MetodeBayar::Qris->value, MetodeBayar::EWallet->value],
            ],
            [
                'kode' => 'GYH-02',
                'nama_pos' => 'Hiburan & Langganan Digital',
                'kategori' => KategoriPos::GayaHidup,
                'jatah_anggaran' => 100000,
                'terpakai' => 35000,
                'frekuensi_transaksi' => 2,
                'metode_bayar' => [MetodeBayar::EWallet->value],
            ],
        ];

        $posMap = [];
        foreach ($posAwal as $item) {
            $posMap[$item['kode']] = $demoUser->posUangSaku()->updateOrCreate(
                [
                    'periode' => $periodeAktif,
                    'kode' => $item['kode'],
                ],
                $item
            );
        }

        // Contoh riwayat transaksi harian di bulan berjalan (idempoten: hanya diisi jika belum ada)
        if ($demoUser->transaksiPos()->whereHas('posUangSaku', fn ($q) => $q->where('periode', $periodeAktif))->exists()) {
            return;
        }

        $today = now();
        $day = static fn (int $d): string => $today->copy()->day(min($d, $today->daysInMonth))->format('Y-m-d');

        $contohTransaksi = [
            ['kode' => 'POK-01', 'tanggal' => $day(1), 'nominal' => 850000, 'metode' => MetodeBayar::TransferBank, 'catatan' => 'Transfer sewa kos bulan ini'],
            ['kode' => 'PNJ-01', 'tanggal' => $day(2), 'nominal' => 150000, 'metode' => MetodeBayar::EWallet, 'catatan' => 'Paket data bulanan & patungan Wi-Fi'],
            ['kode' => 'AKD-02', 'tanggal' => $day(4), 'nominal' => 145000, 'metode' => MetodeBayar::TransferBank, 'catatan' => 'Beli sensor & modul mikrokontroler praktikum'],
            ['kode' => 'POK-02', 'tanggal' => $day(6), 'nominal' => 32000, 'metode' => MetodeBayar::Qris, 'catatan' => 'Makan siang warteg & isi ulang galon'],
            ['kode' => 'GYH-01', 'tanggal' => $day(8), 'nominal' => 28000, 'metode' => MetodeBayar::Qris, 'catatan' => 'Kopi kerja tugas kelompok'],
            ['kode' => 'PNJ-02', 'tanggal' => $day(9), 'nominal' => 25000, 'metode' => MetodeBayar::Tunai, 'catatan' => 'Isi bensin motor'],
        ];

        foreach ($contohTransaksi as $row) {
            $pos = $posMap[$row['kode']] ?? null;
            if ($pos === null) {
                continue;
            }

            $trx = new TransaksiPos([
                'tanggal' => $row['tanggal'],
                'nominal' => $row['nominal'],
                'metode_bayar' => $row['metode']->value,
                'catatan' => $row['catatan'],
            ]);
            $trx->user_id = $demoUser->id;
            $trx->pos_uang_saku_id = $pos->id;
            $trx->save();
        }
    }
}