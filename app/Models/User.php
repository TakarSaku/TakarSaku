<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'theme_preference',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return HasMany<PosUangSaku, $this>
     */
    public function posUangSaku(): HasMany
    {
        return $this->hasMany(PosUangSaku::class);
    }

    /**
     * @return HasMany<TransaksiPos, $this>
     */
    public function transaksiPos(): HasMany
    {
        return $this->hasMany(TransaksiPos::class);
    }

    /**
     * @return HasMany<PendapatanBulanan, $this>
     */
    public function pendapatanBulanan(): HasMany
    {
        return $this->hasMany(PendapatanBulanan::class);
    }
}