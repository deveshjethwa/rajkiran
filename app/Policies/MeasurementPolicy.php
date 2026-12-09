<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Measurement;
use App\Models\User;

class MeasurementPolicy
{
    public function view(User $user, Measurement $measurement): bool
    {
        if ($user->hasPermission(Permission::Measurements)) {
            return true;
        }

        if ($user->isStaff()) {
            return $user->assignedOrders()->whereHas('items', fn ($q) => $q->where('measurement_id', $measurement->id))->exists();
        }

        return $user->isCustomer() && $measurement->customer?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::Measurements);
    }

    public function delete(User $user, Measurement $measurement): bool
    {
        return $user->isAdmin() && ! $measurement->newQuery()->whereKey($measurement->id)->whereExists(fn ($q) => $q->from('order_items')->whereColumn('order_items.measurement_id', 'measurements.id'))->exists();
    }
}
