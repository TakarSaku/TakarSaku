<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MetodeBayar;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiPos extends Model
{
    use HasFactory;

    protected $table = 'transaksi_pos';

    /**
     * user_id dan pos_uang_saku_id tidak dimasukkan ke $fillable
     * untuk mencegah manipulasi kepemilikan lewat Mass Assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tanggal',
        'nominal',
        'metode_bayar',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'decimal:2',
            'metode_bayar' => MetodeBayar::class,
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
     * @return BelongsTo<PosUangSaku, $this>
     */
    public function posUangSaku(): BelongsTo
    {
        return $this->belongsTo(PosUangSaku::class, 'pos_uang_saku_id');
    }
}