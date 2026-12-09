<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PosUangSaku;
use App\Models\User;

class PosUangSakuPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, PosUangSaku $pos): bool
    {
        return $pos->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, PosUangSaku $pos): bool
    {
        return $pos->user_id === $user->id;
    }

    public function delete(User $user, PosUangSaku $pos): bool
    {
        return $pos->user_id === $user->id;
    }
}