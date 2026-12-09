<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::Orders);
    }

    public function view(User $user, Order $order): bool
    {
        if ($user->hasPermission(Permission::Orders)) {
            return true;
        }

        if ($user->isStaff()) {
            return $order->assigned_to === $user->id;
        }

        return $user->isCustomer() && $order->customer?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::Orders);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->hasPermission(Permission::Orders);
    }

    /**
     * Status changes, progress and work notes from the shop floor.
     */
    public function work(User $user, Order $order): bool
    {
        return $user->hasPermission(Permission::Orders) || ($user->isStaff() && $order->assigned_to === $user->id);
    }

    public function assign(User $user, Order $order): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->isAdmin() && (float) $order->paid_amount === 0.0;
    }
}
