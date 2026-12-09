<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        if ($user->hasPermission(Permission::Payments)) {
            return true;
        }

        return $user->isCustomer() && $payment->customer?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::Payments);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }
}
