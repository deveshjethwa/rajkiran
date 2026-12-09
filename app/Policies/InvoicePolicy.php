<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->hasPermission(Permission::Payments) || $user->hasPermission(Permission::Orders)) {
            return true;
        }

        return $user->isCustomer() && $invoice->customer?->user_id === $user->id;
    }
}
