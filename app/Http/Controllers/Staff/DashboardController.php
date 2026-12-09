<?php

namespace App\Http\Controllers\Staff;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $open = $user->assignedOrders()->open();

        return view('staff.dashboard', [
            'stats' => [
                'open' => (clone $open)->count(),
                'overdue' => $user->assignedOrders()->overdue()->count(),
                'trials' => $user->assignedOrders()->open()->whereBetween('trial_date', [today(), today()->addDays(7)])->count(),
                'completed' => $user->assignedOrders()->whereIn('status', [OrderStatus::ReadyForDelivery->value, OrderStatus::Delivered->value])->whereMonth('updated_at', now()->month)->count(),
            ],
            'orders' => (clone $open)->with(['customer', 'items'])->orderByRaw('delivery_date is null, delivery_date asc')->take(10)->get(),
            'trials' => $user->assignedOrders()->open()->with('customer')->whereNotNull('trial_date')->whereBetween('trial_date', [today(), today()->addDays(7)])->orderBy('trial_date')->get(),
            'deliveries' => $user->assignedOrders()->open()->with('customer')->whereNotNull('delivery_date')->whereBetween('delivery_date', [today(), today()->addDays(7)])->orderBy('delivery_date')->get(),
        ]);
    }
}
