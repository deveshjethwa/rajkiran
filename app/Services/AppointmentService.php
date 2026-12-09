<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\NotificationEvent;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\NewAppointmentRequested;
use App\Support\SequenceGenerator;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function __construct(protected Settings $settings, protected SequenceGenerator $sequences, protected WhatsAppService $whatsapp) {}

    /**
     * All configured slots for a date with their availability.
     *
     * @return list<array{time: string, label: string, available: bool}>
     */
    public function slots(Carbon|string $date, ?int $ignoreAppointmentId = null): array
    {
        $date = Carbon::parse($date)->startOfDay();

        if (! $this->isBookableDate($date)) {
            return [];
        }

        $step = max(10, (int) $this->settings->get('appointment_slot_minutes', 30));
        $capacity = max(1, (int) $this->settings->get('appointment_slot_capacity', 1));
        $start = Carbon::parse($date->toDateString().' '.$this->settings->get('appointment_start_time', '10:00'));
        $end = Carbon::parse($date->toDateString().' '.$this->settings->get('appointment_end_time', '20:00'));

        $booked = Appointment::query()
            ->whereDate('appointment_date', $date)
            ->whereIn('status', array_map(fn ($s) => $s->value, AppointmentStatus::blocking()))
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->selectRaw('time_slot, count(*) as total')
            ->groupBy('time_slot')
            ->pluck('total', 'time_slot');

        $slots = [];
        for ($time = $start->copy(); $time->lt($end); $time->addMinutes($step)) {
            $slots[] = [
                'time' => $time->format('H:i'),
                'label' => $time->format('g:i A'),
                'available' => $time->isFuture() && (int) ($booked[$time->format('H:i')] ?? 0) < $capacity,
            ];
        }

        return $slots;
    }

    public function isBookableDate(Carbon $date): bool
    {
        if ($date->lt(today()) || $date->gt(today()->addDays((int) $this->settings->get('appointment_max_days_ahead', 60)))) {
            return false;
        }

        return ! in_array((string) $date->dayOfWeek, array_map('strval', (array) $this->settings->get('appointment_closed_days', [])), true);
    }

    public function isSlotAvailable(string $date, string $time, ?int $ignoreAppointmentId = null): bool
    {
        return collect($this->slots($date, $ignoreAppointmentId))->contains(fn ($slot) => $slot['time'] === $time && $slot['available']);
    }

    /**
     * @param  array{customer_id?: int|null, name: string, phone: string, email?: string|null, purpose: string, appointment_date: string, time_slot: string, notes?: string|null}  $data
     */
    public function book(array $data): Appointment
    {
        if (! $this->settings->bool('appointment_enabled')) {
            throw ValidationException::withMessages(['appointment_date' => 'Online booking is currently unavailable. Please call us to book.']);
        }

        // Serialise bookings per slot so two visitors cannot take the last place at the same time.
        $appointment = Cache::lock('appointment-slot:'.$data['appointment_date'].':'.$data['time_slot'], 10)->block(5, function () use ($data): Appointment {
            if (! $this->isSlotAvailable($data['appointment_date'], $data['time_slot'])) {
                throw ValidationException::withMessages(['time_slot' => 'Sorry, that time slot is not available. Please choose another slot.']);
            }

            return Appointment::query()->create([
                ...$data,
                'reference' => $this->sequences->appointmentReference(),
                'status' => AppointmentStatus::Pending,
            ]);
        });

        Notification::send(User::query()->whereIn('role', [Role::SuperAdmin->value, Role::Admin->value])->where('is_active', true)->get(), new NewAppointmentRequested($appointment));

        return $appointment;
    }

    /**
     * Confirm an appointment while guaranteeing slot capacity is not exceeded.
     */
    public function confirm(Appointment $appointment, User $actor, ?string $adminNotes = null): Appointment
    {
        DB::transaction(function () use ($appointment, $actor, $adminNotes): void {
            $this->assertCapacity($appointment->appointment_date->toDateString(), $appointment->time_slot, $appointment->id);

            $appointment->update([
                'status' => AppointmentStatus::Confirmed,
                'handled_by' => $actor->id,
                'admin_notes' => $adminNotes ?? $appointment->admin_notes,
            ]);
        });

        $this->whatsapp->notifyForAppointment(NotificationEvent::AppointmentConfirmed, $appointment, $actor);

        return $appointment;
    }

    public function reschedule(Appointment $appointment, string $date, string $time, User $actor, ?string $adminNotes = null): Appointment
    {
        if (! $this->isBookableDate(Carbon::parse($date)) || ! collect($this->slots($date, $appointment->id))->contains(fn ($s) => $s['time'] === $time && $s['available'])) {
            throw ValidationException::withMessages(['time_slot' => 'The selected new slot is not available.']);
        }

        DB::transaction(function () use ($appointment, $date, $time, $actor, $adminNotes): void {
            $this->assertCapacity($date, $time, $appointment->id);

            $appointment->update([
                'appointment_date' => $date,
                'time_slot' => $time,
                'status' => AppointmentStatus::Confirmed,
                'handled_by' => $actor->id,
                'reminder_sent_at' => null,
                'admin_notes' => $adminNotes ?? $appointment->admin_notes,
            ]);
        });

        $this->whatsapp->notifyForAppointment(NotificationEvent::AppointmentConfirmed, $appointment->refresh(), $actor);

        return $appointment;
    }

    public function setStatus(Appointment $appointment, AppointmentStatus $status, ?User $actor, ?string $adminNotes = null): Appointment
    {
        if ($status === AppointmentStatus::Confirmed && $actor) {
            return $this->confirm($appointment, $actor, $adminNotes);
        }

        $appointment->update([
            'status' => $status,
            'handled_by' => $actor?->id ?? $appointment->handled_by,
            'admin_notes' => $adminNotes ?? $appointment->admin_notes,
        ]);

        return $appointment;
    }

    /**
     * Send reminders for confirmed appointments on the given date.
     */
    public function sendReminders(Carbon $date): int
    {
        $count = 0;

        Appointment::query()
            ->with('customer')
            ->whereDate('appointment_date', $date)
            ->where('status', AppointmentStatus::Confirmed->value)
            ->whereNull('reminder_sent_at')
            ->each(function (Appointment $appointment) use (&$count): void {
                $this->whatsapp->notifyForAppointment(NotificationEvent::AppointmentReminder, $appointment);
                $appointment->update(['reminder_sent_at' => now()]);
                $count++;
            });

        return $count;
    }

    protected function assertCapacity(string $date, string $time, int $ignoreId): void
    {
        $capacity = max(1, (int) $this->settings->get('appointment_slot_capacity', 1));

        $taken = Appointment::query()
            ->whereDate('appointment_date', $date)
            ->where('time_slot', $time)
            ->where('status', AppointmentStatus::Confirmed->value)
            ->whereKeyNot($ignoreId)
            ->lockForUpdate()
            ->count();

        if ($taken >= $capacity) {
            throw ValidationException::withMessages(['time_slot' => 'This time slot is already fully booked with a confirmed appointment.']);
        }
    }
}
