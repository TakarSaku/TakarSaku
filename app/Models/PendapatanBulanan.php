<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendapatanBulanan extends Model
{
    use HasFactory;

    protected $table = 'pendapatan_bulanan';

    /**
     * user_id tidak dimasukkan ke $fillable untuk mencegah manipulasi Mass Assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'periode',
        'nominal',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}