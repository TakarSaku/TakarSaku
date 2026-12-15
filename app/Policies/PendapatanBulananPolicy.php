<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PendapatanBulanan;
use App\Models\User;

class PendapatanBulananPolicy
{
    public function view(User $user, PendapatanBulanan $pendapatan): bool
    {
        return $pendapatan->user_id === $user->id;
    }

    public function update(User $user, PendapatanBulanan $pendapatan): bool
    {
        return $pendapatan->user_id === $user->id;
    }

    public function delete(User $user, PendapatanBulanan $pendapatan): bool
    {
        return $pendapatan->user_id === $user->id;
    }
}