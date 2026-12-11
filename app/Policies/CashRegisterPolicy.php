<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CashRegister;
use App\Models\User;

class CashRegisterPolicy
{
    public function view(User $user, CashRegister $cash): bool
    {
        return $user->role === UserRole::Admin || $cash->user_id === $user->id;
    }

    public function close(User $user, CashRegister $cash): bool
    {
        return $this->view($user, $cash);
    }
}
