<?php

namespace App\Http\Controllers\Customer;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AppointmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.appointments.index', [
            'appointments' => DashboardController::customer($request)->appointments()->latest('appointment_date')->latest('time_slot')->paginate(15),
        ]);
    }

    public function cancel(Request $request, Appointment $appointment, AppointmentService $appointments): RedirectResponse
    {
        Gate::authorize('cancel', $appointment);

        $appointments->setStatus($appointment, AppointmentStatus::Cancelled, null, $appointment->admin_notes);

        return back()->with('success', 'Your appointment has been cancelled.');
    }
}
