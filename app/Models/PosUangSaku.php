<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\KategoriPos;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosUangSaku extends Model
{
    use HasFactory;

    protected $table = 'pos_uang_saku';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'periode',
        'kode',
        'nama_pos',
        'kategori',
        'jatah_anggaran',
        'terpakai',
        'frekuensi_transaksi',
        'metode_bayar',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kategori' => KategoriPos::class,
            'jatah_anggaran' => 'decimal:2',
            'terpakai' => 'decimal:2',
            'frekuensi_transaksi' => 'integer',
            'metode_bayar' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<TransaksiPos, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiPos::class, 'pos_uang_saku_id');
    }
}