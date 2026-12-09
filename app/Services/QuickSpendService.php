<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PosUangSaku;
use App\Models\TransaksiPos;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QuickSpendService
{
    /**
     * Mencatat pengeluaran cepat secara atomik (Pola A - Hybrid Atomik):
     * 1. Simpan baris baru di transaksi_pos
     * 2. Tambah terpakai dan frekuensi_transaksi pada pos_uang_saku
     * 3. Tambahkan metode_bayar ke daftar pos jika belum terdaftar
     *
     * @param  array{tanggal: string, nominal: float|int|string, metode_bayar: string, catatan?: string|null}  $data
     */
    public function record(User $user, PosUangSaku $pos, array $data): TransaksiPos
    {
        if ($pos->user_id !== $user->id) {
            throw new InvalidArgumentException('Pos pengeluaran bukan milik pengguna ini.');
        }

        return DB::transaction(function () use ($user, $pos, $data): TransaksiPos {
            /** @var PosUangSaku $lockedPos */
            $lockedPos = PosUangSaku::query()
                ->whereKey($pos->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $nominal = round((float) $data['nominal'], 2);
            $metode = (string) $data['metode_bayar'];

            $transaksi = new TransaksiPos([
                'tanggal' => $data['tanggal'],
                'nominal' => $nominal,
                'metode_bayar' => $metode,
                'catatan' => isset($data['catatan']) && trim((string) $data['catatan']) !== ''
                    ? trim((string) $data['catatan'])
                    : null,
            ]);
            $transaksi->user_id = $user->id;
            $transaksi->pos_uang_saku_id = $lockedPos->id;
            $transaksi->save();

            $metodePos = is_array($lockedPos->metode_bayar) ? $lockedPos->metode_bayar : [];
            if (! in_array($metode, $metodePos, true)) {
                $metodePos[] = $metode;
            }

            $lockedPos->update([
                'terpakai' => round((float) $lockedPos->terpakai + $nominal, 2),
                'frekuensi_transaksi' => $lockedPos->frekuensi_transaksi + 1,
                'metode_bayar' => array_values($metodePos),
            ]);

            return $transaksi;
        });
    }

    /**
     * Menghapus transaksi dan mengembalikan (mengurangi) terpakai + frekuensi pos secara atomik.
     * Nilai dijaga minimal 0 agar aman terhadap koreksi manual Pola A.
     */
    public function delete(TransaksiPos $transaksi): void
    {
        DB::transaction(function () use ($transaksi): void {
            /** @var PosUangSaku|null $lockedPos */
            $lockedPos = PosUangSaku::query()
                ->whereKey($transaksi->pos_uang_saku_id)
                ->where('user_id', $transaksi->user_id)
                ->lockForUpdate()
                ->first();

            $nominal = round((float) $transaksi->nominal, 2);

            if ($lockedPos !== null) {
                $lockedPos->update([
                    'terpakai' => max(0.0, round((float) $lockedPos->terpakai - $nominal, 2)),
                    'frekuensi_transaksi' => max(0, $lockedPos->frekuensi_transaksi - 1),
                ]);
            }

            $transaksi->delete();
        });
    }
}