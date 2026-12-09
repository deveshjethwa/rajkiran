<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Services\AppointmentService;
use App\Support\SequenceGenerator;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(protected AppointmentService $appointments) {}

    public function index(Request $request): View
    {
        $view = $request->string('view')->toString();

        $appointments = Appointment::query()
            ->with('customer')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->string('q').'%')->orWhere('phone', 'like', '%'.$request->string('q').'%')->orWhere('reference', 'like', '%'.$request->string('q').'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('appointment_date', $request->date('date')))
            ->when($view === 'upcoming' || $view === '', fn ($q) => $q->whereDate('appointment_date', '>=', today())->orderBy('appointment_date')->orderBy('time_slot'))
            ->when($view === 'past', fn ($q) => $q->whereDate('appointment_date', '<', today())->orderByDesc('appointment_date'))
            ->when($view === 'all', fn ($q) => $q->orderByDesc('appointment_date'))
            ->paginate(20)->withQueryString();

        return view('admin.appointments.index', [
            'appointments' => $appointments,
            'statuses' => AppointmentStatus::options(),
            'pendingCount' => Appointment::query()->where('status', AppointmentStatus::Pending->value)->count(),
        ]);
    }

    public function calendar(Request $request): View
    {
        $month = $request->filled('month') ? Carbon::createFromFormat('Y-m', $request->string('month')->toString())->startOfMonth() : now()->startOfMonth();

        $appointments = Appointment::query()
            ->whereBetween('appointment_date', [$month->copy()->startOfWeek(Carbon::MONDAY)->toDateString(), $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->toDateString()])
            ->whereNotIn('status', [AppointmentStatus::Rejected->value, AppointmentStatus::Cancelled->value])
            ->orderBy('time_slot')
            ->get()
            ->groupBy(fn ($a) => $a->appointment_date->toDateString());

        return view('admin.appointments.calendar', ['month' => $month, 'appointments' => $appointments]);
    }

    public function create(Request $request, Settings $settings): View
    {
        return view('admin.appointments.create', [
            'purposes' => (array) $settings->get('appointment_purposes', []),
            'customer' => $request->filled('customer') ? Customer::query()->find($request->integer('customer')) : null,
        ]);
    }

    public function store(Request $request, SequenceGenerator $sequences): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{10,15}$/'],
            'email' => ['nullable', 'email'],
            'purpose' => ['required', 'string', 'max:120'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time_slot' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'confirm' => ['nullable', 'boolean'],
        ]);

        if (! $this->appointments->isSlotAvailable($data['appointment_date'], $data['time_slot'])) {
            throw ValidationException::withMessages(['time_slot' => 'That slot is not available.']);
        }

        $appointment = Appointment::query()->create([
            ...collect($data)->except('confirm')->all(),
            'reference' => $sequences->appointmentReference(),
            'status' => AppointmentStatus::Pending,
            'handled_by' => $request->user()->id,
        ]);

        if ($request->boolean('confirm')) {
            $this->appointments->confirm($appointment, $request->user());
        }

        return redirect()->route('admin.appointments.show', $appointment)->with('success', 'Appointment created.');
    }

    public function show(Appointment $appointment): View
    {
        return view('admin.appointments.show', [
            'appointment' => $appointment->load(['customer', 'handler']),
            'statuses' => AppointmentStatus::options(),
        ]);
    }

    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate(['admin_notes' => ['nullable', 'string', 'max:1000']]);
        $appointment->update($data);

        return back()->with('success', 'Notes saved.');
    }

    public function status(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(AppointmentStatus::class)],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->appointments->setStatus($appointment, AppointmentStatus::from($data['status']), $request->user(), $data['admin_notes'] ?? null);

        return $this->done($request, 'Appointment marked '.strtolower($appointment->status->label()).'.', reload: true);
    }

    public function reschedule(Request $request, Appointment $appointment): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time_slot' => ['required', 'date_format:H:i'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->appointments->reschedule($appointment, $data['appointment_date'], $data['time_slot'], $request->user(), $data['admin_notes'] ?? null);

        return $this->done($request, 'Appointment rescheduled and confirmed.', reload: true);
    }
}
