<?php

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentService;
use App\Support\Settings;

function nextOpenDate(): string
{
    return today()->addDays(2)->toDateString();
}

beforeEach(function () {
    app(Settings::class)->set(['appointment_enabled' => true, 'appointment_slot_capacity' => 1, 'appointment_closed_days' => []]);
});

function bookingPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Anita Desai',
        'phone' => '9811122233',
        'purpose' => 'Measurement',
        'appointment_date' => nextOpenDate(),
        'time_slot' => '11:00',
    ], $overrides);
}

test('visitors can book an available slot', function () {
    $this->post(route('appointments.store'), bookingPayload())->assertRedirect();

    $appointment = Appointment::query()->firstOrFail();
    expect($appointment->status)->toBe(AppointmentStatus::Pending)
        ->and($appointment->time_slot)->toBe('11:00');
});

test('the same slot cannot be double booked', function () {
    $this->post(route('appointments.store'), bookingPayload())->assertRedirect();
    $this->post(route('appointments.store'), bookingPayload(['phone' => '9822233344']))->assertSessionHasErrors('time_slot');

    expect(Appointment::query()->count())->toBe(1);
});

test('booked slots are reported as unavailable', function () {
    $this->post(route('appointments.store'), bookingPayload());

    $slot = collect($this->getJson(route('appointments.slots', ['date' => nextOpenDate()]))->assertOk()->json('slots'))
        ->firstWhere('time', '11:00');

    expect($slot['available'])->toBeFalse();
});

test('a cancelled appointment frees its slot', function () {
    $this->post(route('appointments.store'), bookingPayload());
    app(AppointmentService::class)->setStatus(Appointment::query()->firstOrFail(), AppointmentStatus::Cancelled, null);

    $this->post(route('appointments.store'), bookingPayload(['phone' => '9822233344']))->assertSessionHasNoErrors();
});

test('admins can confirm an appointment', function () {
    $admin = User::factory()->admin()->create();
    $this->post(route('appointments.store'), bookingPayload());
    $appointment = Appointment::query()->firstOrFail();

    $this->actingAs($admin)->patch(route('admin.appointments.status', $appointment), ['status' => 'confirmed']);

    expect($appointment->refresh()->status)->toBe(AppointmentStatus::Confirmed);
});

test('closed days cannot be booked', function () {
    app(Settings::class)->set(['appointment_closed_days' => [today()->addDays(2)->dayOfWeek]]);

    $this->post(route('appointments.store'), bookingPayload())->assertSessionHasErrors();

    expect(Appointment::query()->count())->toBe(0);
});
