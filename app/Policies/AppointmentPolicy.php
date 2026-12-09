<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Enums\Permission;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function view(User $user, Appointment $appointment): bool
    {
        return $user->hasPermission(Permission::Appointments)
            || ($user->isCustomer() && $appointment->customer?->user_id === $user->id);
    }

    public function manage(User $user, Appointment $appointment): bool
    {
        return $user->hasPermission(Permission::Appointments);
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $this->view($user, $appointment)
            && in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)
            && $appointment->appointment_date->gte(today());
    }
}
