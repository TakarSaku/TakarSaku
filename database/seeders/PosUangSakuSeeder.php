<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\KategoriPos;
use App\Models\PosUangSaku;
use App\Models\TransaksiPos;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PosUangSakuSeeder extends Seeder
{
    public function run(): void
    {
        $isLocalOrTest = app()->isLocal() || app()->runningUnitTests();

        $demoEmail = config('takarsaku.demo_email') ?: ($isLocalOrTest ? 'demo@takarsaku.test' : null);
        $demoPassword = config('takarsaku.demo_password') ?: ($isLocalOrTest ? 'password123' : null);
        $demoName = (string) (config('takarsaku.demo_name') ?: 'Mahasiswa Demo');

        if (blank($demoEmail) || blank($demoPassword)) {
            $this->command?->info('PosUangSakuSeeder dilewati: DEMO_USER_EMAIL / DEMO_USER_PASSWORD belum diatur.');

            return;
        }

        $periode = now()->format('Y-m');

        DB::transaction(function () use ($demoName, $demoEmail, $demoPassword, $periode): void {
            $demoUser = User::updateOrCreate(
                ['email' => (string) $demoEmail],
                [
                    'name' => $demoName,
                    'password' => Hash::make((string) $demoPassword),
                    'theme_preference' => 'light',
                ]
            );

            // Plafon Pendapatan Demo: Rp 3.200.000
            // Setelah 10 pos (Total Jatah Rp 3.000.000) => Sisa Belum Dialokasikan Rp 200.000 (93,8%)
            $demoUser->pendapatanBulanan()->updateOrCreate(
                ['periode' => $periode],
                [
                    'nominal' => 3200000,
                    'catatan' => 'Kiriman Orang Tua & Beasiswa Bulanan',
                ]
            );

            // 10 Pos Demo: Total Jatah Rp 3.000.000, Terpakai Rp 2.660.000, Sisa Kotor Rp 340.000
            // Cadangan 5% => +Rp 190.000 (Batas Aman) | Cadangan 15% => -Rp 110.000 (Defisit Cadangan)
            $posDataset = [
                [
                    'kode' => 'POK-01',
                    'nama_pos' => 'Sewa Kos & Listrik',
                    'kategori' => KategoriPos::KebutuhanPokok,
                    'jatah_anggaran' => 850000,
                    'terpakai' => 850000,
                    'frekuensi_transaksi' => 1,
                    'metode_bayar' => ['Transfer Bank'],
                ],
                [
                    'kode' => 'POK-02',
                    'nama_pos' => 'Makan Harian',
                    'kategori' => KategoriPos::KebutuhanPokok,
                    'jatah_anggaran' => 900000,
                    'terpakai' => 810000,
                    'frekuensi_transaksi' => 45,
                    'metode_bayar' => ['Tunai', 'QRIS'],
                ],
                [
                    'kode' => 'POK-03',
                    'nama_pos' => 'Laundry & Kebutuhan Kos',
                    'kategori' => KategoriPos::KebutuhanPokok,
                    'jatah_anggaran' => 150000,
                    'terpakai' => 120000,
                    'frekuensi_transaksi' => 6,
                    'metode_bayar' => ['Tunai', 'QRIS'],
                ],
                [
                    'kode' => 'AKD-01',
                    'nama_pos' => 'Fotokopi & Buku Kuliah',
                    'kategori' => KategoriPos::Akademik,
                    'jatah_anggaran' => 150000,
                    'terpakai' => 110000,
                    'frekuensi_transaksi' => 5,
                    'metode_bayar' => ['Tunai', 'QRIS'],
                ],
                [
                    'kode' => 'AKD-02',
                    'nama_pos' => 'Komponen Praktikum',
                    'kategori' => KategoriPos::Akademik,
                    'jatah_anggaran' => 250000,
                    'terpakai' => 280000,
                    'frekuensi_transaksi' => 4,
                    'metode_bayar' => ['Transfer Bank', 'E-Wallet'],
                ],
                [
                    'kode' => 'PNJ-01',
                    'nama_pos' => 'Transportasi & BBM',
                    'kategori' => KategoriPos::Penunjang,
                    'jatah_anggaran' => 200000,
                    'terpakai' => 160000,
                    'frekuensi_transaksi' => 12,
                    'metode_bayar' => ['Tunai', 'E-Wallet'],
                ],
                [
                    'kode' => 'PNJ-02',
                    'nama_pos' => 'Kuota Internet & Pulsa',
                    'kategori' => KategoriPos::Penunjang,
                    'jatah_anggaran' => 150000,
                    'terpakai' => 130000,
                    'frekuensi_transaksi' => 2,
                    'metode_bayar' => ['E-Wallet'],
                ],
                [
                    'kode' => 'PNJ-03',
                    'nama_pos' => 'Kesehatan & Obat Ringan',
                    'kategori' => KategoriPos::Penunjang,
                    'jatah_anggaran' => 100000,
                    'terpakai' => 40000,
                    'frekuensi_transaksi' => 2,
                    'metode_bayar' => ['QRIS'],
                ],
                [
                    'kode' => 'GYH-01',
                    'nama_pos' => 'Kopi & Nongkrong',
                    'kategori' => KategoriPos::GayaHidup,
                    'jatah_anggaran' => 150000,
                    'terpakai' => 110000,
                    'frekuensi_transaksi' => 6,
                    'metode_bayar' => ['QRIS'],
                ],
                [
                    'kode' => 'GYH-02',
                    'nama_pos' => 'Hiburan & Langganan Digital',
                    'kategori' => KategoriPos::GayaHidup,
                    'jatah_anggaran' => 100000,
                    'terpakai' => 50000,
                    'frekuensi_transaksi' => 2,
                    'metode_bayar' => ['E-Wallet'],
                ],
            ];

            /** @var array<string, PosUangSaku> $posMap */
            $posMap = [];

            foreach ($posDataset as $item) {
                $posMap[$item['kode']] = $demoUser->posUangSaku()->updateOrCreate(
                    [
                        'periode' => $periode,
                        'kode' => $item['kode'],
                    ],
                    [
                        'nama_pos' => $item['nama_pos'],
                        'kategori' => $item['kategori'],
                        'jatah_anggaran' => $item['jatah_anggaran'],
                        'terpakai' => $item['terpakai'],
                        'frekuensi_transaksi' => $item['frekuensi_transaksi'],
                        'metode_bayar' => $item['metode_bayar'],
                    ]
                );
            }

            // 6 Contoh Transaksi Harian (memakai tanggal 01-06 agar valid di setiap bulan)
            $transaksiDataset = [
                [
                    'kode' => 'POK-01',
                    'tanggal' => "{$periode}-01",
                    'nominal' => 850000,
                    'metode_bayar' => 'Transfer Bank',
                    'catatan' => 'Pembayaran sewa kos dan token listrik bulanan',
                ],
                [
                    'kode' => 'PNJ-02',
                    'tanggal' => "{$periode}-02",
                    'nominal' => 75000,
                    'metode_bayar' => 'E-Wallet',
                    'catatan' => 'Paket data internet bulanan',
                ],
                [
                    'kode' => 'AKD-02',
                    'tanggal' => "{$periode}-03",
                    'nominal' => 145000,
                    'metode_bayar' => 'Transfer Bank',
                    'catatan' => 'Pembelian modul sensor dan kabel jumper praktikum',
                ],
                [
                    'kode' => 'PNJ-01',
                    'tanggal' => "{$periode}-04",
                    'nominal' => 35000,
                    'metode_bayar' => 'Tunai',
                    'catatan' => 'Isi BBM motor untuk berangkat kampus',
                ],
                [
                    'kode' => 'GYH-01',
                    'tanggal' => "{$periode}-05",
                    'nominal' => 28000,
                    'metode_bayar' => 'QRIS',
                    'catatan' => 'Kopi susu sambil mengerjakan laporan kelompok',
                ],
                [
                    'kode' => 'POK-02',
                    'tanggal' => "{$periode}-06",
                    'nominal' => 32000,
                    'metode_bayar' => 'QRIS',
                    'catatan' => 'Makan siang warteg & isi ulang galon',
                ],
            ];

            foreach ($transaksiDataset as $trx) {
                $pos = $posMap[$trx['kode']] ?? null;
                if ($pos === null) {
                    continue;
                }

                TransaksiPos::firstOrCreate(
                    [
                        'user_id' => $demoUser->id,
                        'pos_uang_saku_id' => $pos->id,
                        'tanggal' => $trx['tanggal'],
                        'nominal' => $trx['nominal'],
                        'catatan' => $trx['catatan'],
                    ],
                    [
                        'metode_bayar' => $trx['metode_bayar'],
                    ]
                );
            }
        });
    }
}