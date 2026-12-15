<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\KategoriPos;
use App\Enums\StatusSerapan;
use App\Models\PosUangSaku;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BudgetEvaluatorService
{
    /** @var list<int> */
    public const VALID_RESERVE_PERCENTS = [0, 5, 10, 15, 20];

    public const DEFAULT_RESERVE_PERCENT = 5;

    /** @var array<string, string> */
    public const BULAN_LABELS = [
        '01' => 'Januari',
        '02' => 'Februari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember',
    ];

    /**
     * Memastikan persentase cadangan selalu berada di whitelist 0–20%.
     */
    public function normalizeReservePercent(mixed $input): int
    {
        $value = is_numeric($input) ? (int) $input : self::DEFAULT_RESERVE_PERCENT;

        return in_array($value, self::VALID_RESERVE_PERCENTS, true)
            ? $value
            : self::DEFAULT_RESERVE_PERCENT;
    }

    /**
     * Memvalidasi parameter tahun (default tahun berjalan).
     */
    public function normalizeYear(mixed $input): int
    {
        $year = is_numeric($input) ? (int) $input : now()->year;

        return ($year >= 2020 && $year <= 2099) ? $year : now()->year;
    }

    /**
     * Memvalidasi parameter bulan ('01'..'12' atau 'all' untuk rekap tahunan).
     */
    public function normalizeMonth(mixed $input, bool $allowAll = true): string
    {
        $raw = strtolower(trim((string) $input));

        if ($allowAll && $raw === 'all') {
            return 'all';
        }

        if (is_numeric($raw)) {
            $padded = str_pad((string) ((int) $raw), 2, '0', STR_PAD_LEFT);
            if (array_key_exists($padded, self::BULAN_LABELS)) {
                return $padded;
            }
        }

        return now()->format('m');
    }

    /**
     * Memvalidasi format periode YYYY-MM (default bulan berjalan).
     */
    public function normalizePeriode(mixed $input): string
    {
        $raw = trim((string) $input);

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $raw) === 1) {
            return $raw;
        }

        return now()->format('Y-m');
    }

    /**
     * Format label manusia untuk periode (misal '2026-12' -> 'Desember 2026').
     */
    public function formatPeriodeLabel(string $periode): string
    {
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $periode, $matches) !== 1) {
            return $periode;
        }

        $bulan = self::BULAN_LABELS[$matches[2]] ?? $matches[2];

        return "{$bulan} {$matches[1]}";
    }

    /**
     * Menghitung periode 1 bulan sebelumnya (misal '2027-01' -> '2026-12').
     */
    public function previousPeriode(string $periode): string
    {
        return Carbon::createFromFormat('Y-m', $this->normalizePeriode($periode))
            ->startOfMonth()
            ->subMonth()
            ->format('Y-m');
    }

    /**
     * Menghasilkan daftar tahun berurutan (terbaru ke lama) menggunakan perulangan for.
     *
     * @return list<int>
     */
    public function buildYearRange(int $startYear, int $endYear): array
    {
        $years = [];
        for ($year = $endYear; $year >= $startYear; $year--) {
            $years[] = $year;
        }

        return $years;
    }

    /**
     * Menghitung sisa saldo pendapatan yang belum dialokasikan secara dinamis (Soft Warning).
     *
     * @return array<string, mixed>
     */
    public function evaluateIncomeAllocation(?float $totalPendapatan, float $totalJatah): array
    {
        $totalJatah = round(max(0.0, $totalJatah), 2);

        if ($totalPendapatan === null) {
            return [
                'has_pendapatan' => false,
                'total_pendapatan' => 0.0,
                'total_jatah' => $totalJatah,
                'sisa_belum_dialokasikan' => 0.0,
                'persen_alokasi' => 0.0,
                'is_over_allocated' => false,
                'nominal_over_allocated' => 0.0,
                'status_alokasi' => 'Belum Diatur',
            ];
        }

        $totalPendapatan = round(max(0.0, $totalPendapatan), 2);
        $sisaBelumDialokasikan = round($totalPendapatan - $totalJatah, 2);
        $persenAlokasi = $totalPendapatan > 0.0
            ? round(($totalJatah / $totalPendapatan) * 100, 2)
            : 0.0;
        $isOverAllocated = $totalJatah > $totalPendapatan;
        $nominalOverAllocated = $isOverAllocated
            ? round($totalJatah - $totalPendapatan, 2)
            : 0.0;

        if ($isOverAllocated) {
            $statusAlokasi = 'Melebihi Pendapatan';
        } elseif (abs($sisaBelumDialokasikan) < 0.01) {
            $statusAlokasi = 'Teralokasi Penuh';
        } else {
            $statusAlokasi = 'Masih Tersedia';
        }

        return [
            'has_pendapatan' => true,
            'total_pendapatan' => $totalPendapatan,
            'total_jatah' => $totalJatah,
            'sisa_belum_dialokasikan' => $sisaBelumDialokasikan,
            'persen_alokasi' => $persenAlokasi,
            'is_over_allocated' => $isOverAllocated,
            'nominal_over_allocated' => $nominalOverAllocated,
            'status_alokasi' => $statusAlokasi,
        ];
    }

    /**
     * Mengurutkan model pos berdasarkan:
     * 1. Periode terbaru ke lama (relevan pada mode Rekap Tahunan)
     * 2. Prioritas Kategori (POK -> AKD -> PNJ -> GYH)
     * 3. Nomor urut kode numerik (01, 02, ..., 10)
     *
     * @param  Collection<int, PosUangSaku>  $items
     * @return Collection<int, PosUangSaku>
     */
    public function sortModels(Collection $items): Collection
    {
        return $items
            ->sort(function (PosUangSaku $a, PosUangSaku $b): int {
                $byPeriode = strcmp($b->periode, $a->periode);
                if ($byPeriode !== 0) {
                    return $byPeriode;
                }

                $byPrioritas = $a->kategori->prioritas() <=> $b->kategori->prioritas();
                if ($byPrioritas !== 0) {
                    return $byPrioritas;
                }

                $numA = $this->extractCodeNumber($a->kode);
                $numB = $this->extractCodeNumber($b->kode);
                if ($numA !== $numB) {
                    return $numA <=> $numB;
                }

                return $a->id <=> $b->id;
            })
            ->values();
    }

    /**
     * Menghasilkan kode otomatis berikutnya (POK-01, AKD-01, PNJ-01, GYH-01)
     * untuk satu user, periode, dan kategori.
     */
    public function generateNextCode(
        User $user,
        string $periode,
        KategoriPos $kategori,
        ?int $ignoreId = null,
        bool $lock = false,
    ): string {
        $prefix = $kategori->prefixKode();
        $periode = $this->normalizePeriode($periode);

        $query = $user->posUangSaku()
            ->where('periode', $periode)
            ->where('kode', 'like', $prefix . '-%');

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        $codes = $query->pluck('kode');
        $maxNumber = 0;

        foreach ($codes as $code) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d{2,3})$/', (string) $code, $matches) === 1) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $next = min(999, $maxNumber + 1);

        return $prefix . '-' . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Peta kode otomatis berikutnya untuk keempat kategori pada suatu periode
     * (dipakai oleh Live Preview Alpine.js di form Tambah/Edit).
     *
     * @return array<string, string>
     */
    public function nextCodesByCategory(User $user, string $periode, ?int $ignoreId = null): array
    {
        $map = [];
        foreach (KategoriPos::cases() as $kategori) {
            $map[$kategori->value] = $this->generateNextCode($user, $periode, $kategori, $ignoreId);
        }

        return $map;
    }

    /**
     * Menyalin struktur alokasi pos dari bulan sebelumnya ke bulan target
     * dengan mereset terpakai = 0 dan frekuensi_transaksi = 0.
     *
     * @return int Jumlah pos yang berhasil disalin
     */
    public function copyFromPreviousPeriode(User $user, string $targetPeriode): int
    {
        $targetPeriode = $this->normalizePeriode($targetPeriode);
        $sourcePeriode = $this->previousPeriode($targetPeriode);

        return DB::transaction(function () use ($user, $sourcePeriode, $targetPeriode): int {
            $sourceItems = $user->posUangSaku()
                ->where('periode', $sourcePeriode)
                ->get();

            if ($sourceItems->isEmpty()) {
                return 0;
            }

            $existingCodes = $user->posUangSaku()
                ->where('periode', $targetPeriode)
                ->lockForUpdate()
                ->pluck('kode')
                ->all();

            $copied = 0;

            foreach ($this->sortModels($sourceItems) as $item) {
                if (in_array($item->kode, $existingCodes, true)) {
                    continue;
                }

                $user->posUangSaku()->create([
                    'periode' => $targetPeriode,
                    'kode' => $item->kode,
                    'nama_pos' => $item->nama_pos,
                    'kategori' => $item->kategori,
                    'jatah_anggaran' => $item->jatah_anggaran,
                    'terpakai' => 0,
                    'frekuensi_transaksi' => 0,
                    'metode_bayar' => $item->metode_bayar ?? [],
                ]);

                $existingCodes[] = $item->kode;
                $copied++;
            }

            return $copied;
        });
    }

    /**
     * Evaluasi satu baris pos pengeluaran sesuai seluruh rumus inti TakarSaku.
     *
     * @return array<string, mixed>
     */
    public function evaluateItem(PosUangSaku $pos, int $persenCadangan = self::DEFAULT_RESERVE_PERCENT): array
    {
        $persenCadangan = $this->normalizeReservePercent($persenCadangan);

        $jatah = (float) $pos->jatah_anggaran;
        $terpakai = (float) $pos->terpakai;

        $danaCadangan = round($jatah * ($persenCadangan / 100), 2);
        $sisaKotor = round($jatah - $terpakai, 2);
        $sisaEfektif = round(($jatah - $danaCadangan) - $terpakai, 2);
        $persenSerapan = $jatah > 0 ? round(($terpakai / $jatah) * 100, 2) : 0.0;

        $status = $this->resolveStatus($persenSerapan);
        $levelSerapan = $this->resolveAbsorptionLevel($persenSerapan);

        return [
            'model' => $pos,
            'id' => $pos->id,
            'periode' => $pos->periode,
            'periode_label' => $this->formatPeriodeLabel($pos->periode),
            'kode' => $pos->kode,
            'nama_pos' => $pos->nama_pos,
            'kategori' => $pos->kategori,
            'prioritas' => $pos->kategori->prioritas(),
            'jatah_anggaran' => $jatah,
            'terpakai' => $terpakai,
            'frekuensi_transaksi' => $pos->frekuensi_transaksi,
            'metode_bayar' => $pos->metode_bayar ?? [],
            'dana_cadangan' => $danaCadangan,
            'sisa_kotor' => $sisaKotor,
            'sisa_efektif' => $sisaEfektif,
            'persen_serapan' => $persenSerapan,
            'status' => $status,
            'level_serapan' => $levelSerapan,
        ];
    }

    /**
     * Evaluasi sekumpulan pos yang sudah diurutkan berbasis prioritas kategori.
     *
     * @param  Collection<int, PosUangSaku>  $items
     * @return Collection<int, array<string, mixed>>
     */
    public function evaluateCollection(Collection $items, int $persenCadangan = self::DEFAULT_RESERVE_PERCENT): Collection
    {
        $persenCadangan = $this->normalizeReservePercent($persenCadangan);

        return $this->sortModels($items)
            ->map(fn (PosUangSaku $pos): array => $this->evaluateItem($pos, $persenCadangan))
            ->values();
    }

    /**
     * Menyusun rekapitulasi total (dipakai di Bento Grid Ringkasan maupun baris total tabel Rincian).
     *
     * @param  Collection<int, array<string, mixed>>  $evaluatedItems
     * @return array<string, mixed>
     */
    public function calculateTotals(Collection $evaluatedItems, int $persenCadangan = self::DEFAULT_RESERVE_PERCENT): array
    {
        $persenCadangan = $this->normalizeReservePercent($persenCadangan);

        $totalJatah = round((float) $evaluatedItems->sum('jatah_anggaran'), 2);
        $totalTerpakai = round((float) $evaluatedItems->sum('terpakai'), 2);
        $totalFrekuensi = (int) $evaluatedItems->sum('frekuensi_transaksi');

        $totalCadangan = round($totalJatah * ($persenCadangan / 100), 2);
        $sisaKotor = round($totalJatah - $totalTerpakai, 2);
        $sisaEfektif = round(($totalJatah - $totalCadangan) - $totalTerpakai, 2);
        $persenSerapan = $totalJatah > 0 ? round(($totalTerpakai / $totalJatah) * 100, 2) : 0.0;

        return [
            'jumlah_pos' => $evaluatedItems->count(),
            'persen_cadangan' => $persenCadangan,
            'total_jatah' => $totalJatah,
            'total_terpakai' => $totalTerpakai,
            'total_frekuensi' => $totalFrekuensi,
            'dana_cadangan' => $totalCadangan,
            'sisa_kotor' => $sisaKotor,
            'sisa_efektif' => $sisaEfektif,
            'status_efektif' => $sisaEfektif >= 0 ? 'Batas Aman' : 'Defisit Cadangan',
            'is_defisit_cadangan' => $sisaEfektif < 0,
            'persen_serapan' => $persenSerapan,
            'status_serapan' => $this->resolveStatus($persenSerapan),
        ];
    }

    /**
     * Membangun seluruh paket data Tab Ringkasan (Bento Grid, Donat CSS, Progres Kategori, Perlu Perhatian).
     *
     * @param  Collection<int, PosUangSaku>  $allItems
     * @return array<string, mixed>
     */
    public function buildDashboardSummary(Collection $allItems, int $persenCadangan = self::DEFAULT_RESERVE_PERCENT): array
    {
        $persenCadangan = $this->normalizeReservePercent($persenCadangan);
        $evaluated = $this->evaluateCollection($allItems, $persenCadangan);
        $totals = $this->calculateTotals($evaluated, $persenCadangan);

        $totalTerpakai = $totals['total_terpakai'];
        $kategoriStats = [];

        foreach (KategoriPos::cases() as $kategori) {
            $group = $evaluated->filter(
                fn (array $item): bool => $item['kategori'] === $kategori
            );

            $jatahKat = round((float) $group->sum('jatah_anggaran'), 2);
            $terpakaiKat = round((float) $group->sum('terpakai'), 2);

            $kategoriStats[] = [
                'kategori' => $kategori,
                'label' => $kategori->value,
                'prefix' => $kategori->prefixKode(),
                'prioritas' => $kategori->prioritas(),
                'warna' => $kategori->warnaGrafik(),
                'jumlah_pos' => $group->count(),
                'jatah_anggaran' => $jatahKat,
                'terpakai' => $terpakaiKat,
                'persen_serapan' => $jatahKat > 0 ? round(($terpakaiKat / $jatahKat) * 100, 2) : 0.0,
                'proporsi_serapan' => $totalTerpakai > 0 ? round(($terpakaiKat / $totalTerpakai) * 100, 2) : 0.0,
            ];
        }

        usort($kategoriStats, fn (array $a, array $b): int => $a['prioritas'] <=> $b['prioritas']);

        $donatGradient = $this->buildConicGradient($kategoriStats, $totalTerpakai);

        $perluPerhatian = $evaluated
            ->filter(fn (array $item): bool => $item['persen_serapan'] >= 80.0)
            ->sort(function (array $a, array $b): int {
                $bySerapan = $b['persen_serapan'] <=> $a['persen_serapan'];
                if ($bySerapan !== 0) {
                    return $bySerapan;
                }

                return $a['prioritas'] <=> $b['prioritas'];
            })
            ->take(4)
            ->values()
            ->all();

        return [
            'totals' => $totals,
            'kategori_stats' => $kategoriStats,
            'donat_gradient' => $donatGradient,
            'perlu_perhatian' => $perluPerhatian,
        ];
    }

    public function resolveStatus(float $persenSerapan): StatusSerapan
    {
        if ($persenSerapan > 100.0) {
            return StatusSerapan::Overbudget;
        } elseif ($persenSerapan >= 80.0) {
            return StatusSerapan::Waspada;
        } else {
            return StatusSerapan::Aman;
        }
    }

    public function resolveAbsorptionLevel(float $persenSerapan): int
    {
        return (int) min(5, max(1, ceil($persenSerapan / 20)));
    }

    private function extractCodeNumber(string $kode): int
    {
        if (preg_match('/-(\d+)$/', $kode, $matches) === 1) {
            return (int) $matches[1];
        }

        return 9999;
    }

    /**
     * @param  list<array<string, mixed>>  $kategoriStats
     */
    private function buildConicGradient(array $kategoriStats, float $totalTerpakai): string
    {
        if ($totalTerpakai <= 0.0) {
            return 'conic-gradient(#d4d4d4 0% 100%)';
        }

        $segments = [];
        $cursor = 0.0;

        foreach ($kategoriStats as $stat) {
            $share = (float) $stat['proporsi_serapan'];
            if ($share <= 0.0) {
                continue;
            }

            $end = min(100.0, round($cursor + $share, 2));
            $segments[] = sprintf('%s %.2f%% %.2f%%', $stat['warna'], $cursor, $end);
            $cursor = $end;
        }

        if ($segments === []) {
            return 'conic-gradient(#d4d4d4 0% 100%)';
        }

        $lastIndex = count($segments) - 1;
        $segments[$lastIndex] = preg_replace('/\d+\.\d+%$/', '100.00%', $segments[$lastIndex]) ?? $segments[$lastIndex];

        return 'conic-gradient(' . implode(', ', $segments) . ')';
    }
}