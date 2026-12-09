<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = DashboardController::customer($request)->orders()
            ->withCount('items')
            ->when($request->string('filter')->toString() === 'active', fn ($q) => $q->open())
            ->when($request->string('filter')->toString() === 'completed', fn ($q) => $q->where('status', 'delivered'))
            ->latest('order_date')->latest('id')->paginate(10)->withQueryString();

        return view('customer.orders.index', ['orders' => $orders]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load([
            'items' => fn ($q) => $q->with(['category', 'design.coverImage', 'measurement']),
            'images', 'payments', 'invoice',
            'activities' => fn ($q) => $q->where('type', 'status'),
        ]);

        return view('customer.orders.show', ['order' => $order]);
    }
}
