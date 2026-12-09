<?php

namespace App\Http\Controllers\Customer;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $customer = self::customer($request);

        return view('customer.dashboard', [
            'customer' => $customer,
            'activeOrders' => $customer->orders()->open()->with('items')->orderBy('delivery_date')->get(),
            'upcomingAppointments' => $customer->appointments()->whereDate('appointment_date', '>=', today())
                ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
                ->orderBy('appointment_date')->orderBy('time_slot')->take(3)->get(),
            'stats' => [
                'orders' => $customer->orders()->count(),
                'measurements' => $customer->measurements()->count(),
                'outstanding' => (float) $customer->orders()->where('status', '!=', 'cancelled')->sum('balance'),
                'paid' => (float) $customer->payments()->sum('amount'),
            ],
        ]);
    }

    /**
     * The signed-in user's customer record (created on demand for legacy accounts).
     */
    public static function customer(Request $request): Customer
    {
        $user = $request->user();

        return $user->customer ?? app(CustomerService::class)->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
        ]);
    }
}
