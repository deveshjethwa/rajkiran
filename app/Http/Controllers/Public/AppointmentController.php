<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookAppointmentRequest;
use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function create(Request $request, Settings $settings): View
    {
        return view('public.appointment', [
            'purposes' => (array) $settings->get('appointment_purposes', []),
            'customer' => $request->user()?->customer,
            'maxDate' => today()->addDays((int) $settings->get('appointment_max_days_ahead', 60))->toDateString(),
            'enabled' => $settings->bool('appointment_enabled'),
        ]);
    }

    public function slots(Request $request, AppointmentService $appointments): JsonResponse
    {
        $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $date = Carbon::parse($request->string('date')->toString());

        return response()->json([
            'date' => $date->toDateString(),
            'open' => $appointments->isBookableDate($date),
            'slots' => $appointments->slots($date),
        ]);
    }

    public function store(BookAppointmentRequest $request, AppointmentService $appointments): RedirectResponse
    {
        $appointment = $appointments->book([
            ...$request->validated(),
            'customer_id' => $request->user()?->customer?->id,
        ]);

        $request->session()->put('booked_appointment', $appointment->reference);

        return redirect()->route('appointments.thanks', $appointment->reference);
    }

    public function thanks(Request $request, string $reference): View
    {
        abort_unless($request->session()->get('booked_appointment') === $reference, 404);

        return view('public.appointment-thanks', [
            'appointment' => Appointment::query()->where('reference', $reference)->firstOrFail(),
        ]);
    }
}
