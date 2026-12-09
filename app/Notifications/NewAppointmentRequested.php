<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

class NewAppointmentRequested extends Notification
{
    public function __construct(public Appointment $appointment) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'icon' => 'calendar-plus',
            'title' => 'New appointment request',
            'message' => "{$this->appointment->name} requested {$this->appointment->purpose} on {$this->appointment->appointment_date->format('d M')} at {$this->appointment->timeLabel()}.",
            'url' => route('admin.appointments.show', $this->appointment),
        ];
    }
}
