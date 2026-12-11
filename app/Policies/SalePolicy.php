<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function print(User $user, Sale $sale): bool
    {
        return $user->role === UserRole::Admin || $sale->cashRegister->user_id === $user->id;
    }

    public function void(User $user, Sale $sale): bool
    {
        return $user->role === UserRole::Admin;
    }
}
