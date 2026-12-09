<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['reference', 'customer_id', 'name', 'phone', 'email', 'purpose', 'appointment_date', 'time_slot', 'status', 'notes', 'admin_notes', 'handled_by', 'reminder_sent_at'])]
class Appointment extends Model
{
    protected function casts(): array
    {
        return ['appointment_date' => 'date', 'status' => AppointmentStatus::class, 'reminder_sent_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function timeLabel(): string
    {
        return Carbon::createFromFormat('H:i', $this->time_slot)->format('g:i A');
    }

    public function isUpcoming(): bool
    {
        return $this->appointment_date->gte(today()) && in_array($this->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true);
    }
}
