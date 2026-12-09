<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $statusCounts = Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $monthStart = now()->startOfMonth()->toDateString();

        $stats = [
            'customers' => Customer::query()->count(),
            'orders' => (int) $statusCounts->sum(),
            'pending' => (int) ($statusCounts[OrderStatus::Pending->value] ?? 0),
            'confirmed' => (int) ($statusCounts[OrderStatus::Confirmed->value] ?? 0),
            'stitching' => (int) collect(OrderStatus::inProgress())->sum(fn ($s) => $statusCounts[$s->value] ?? 0),
            'ready' => (int) ($statusCounts[OrderStatus::ReadyForDelivery->value] ?? 0),
            'delivered' => (int) ($statusCounts[OrderStatus::Delivered->value] ?? 0),
            'today_appointments' => Appointment::query()->whereDate('appointment_date', today())->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])->count(),
            'today_deliveries' => Order::query()->open()->whereDate('delivery_date', today())->count(),
            'revenue' => (float) Payment::query()->sum('amount'),
            'monthly_revenue' => (float) Payment::query()->where('paid_on', '>=', $monthStart)->sum('amount'),
            'outstanding' => (float) Order::query()->where('status', '!=', OrderStatus::Cancelled->value)->sum('balance'),
            'low_stock' => InventoryItem::query()->where('is_active', true)->lowStock()->count(),
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
            'chart' => $this->chartData(),
            'statusCounts' => collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->label() => (int) ($statusCounts[$s->value] ?? 0)]),
            'recentOrders' => Order::query()->with('customer')->latest()->take(6)->get(),
            'recentCustomers' => Customer::query()->latest()->take(5)->get(),
            'upcomingAppointments' => Appointment::query()->whereDate('appointment_date', '>=', today())
                ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
                ->orderBy('appointment_date')->orderBy('time_slot')->take(6)->get(),
            'upcomingDeliveries' => Order::query()->with('customer')->open()->whereNotNull('delivery_date')
                ->whereBetween('delivery_date', [today(), today()->addDays(7)])->orderBy('delivery_date')->take(6)->get(),
            'overdueOrders' => Order::query()->with(['customer', 'tailor'])->overdue()->orderBy('delivery_date')->take(6)->get(),
            'recentPayments' => Payment::query()->with(['customer', 'order'])->latest('id')->take(6)->get(),
        ]);
    }

    /**
     * Revenue and order counts for the last 12 months.
     *
     * @return array{labels: list<string>, revenue: list<float>, orders: list<int>}
     */
    protected function chartData(): array
    {
        $start = now()->startOfMonth()->subMonths(11);

        $payments = Payment::query()->where('paid_on', '>=', $start->toDateString())->get(['paid_on', 'amount'])
            ->groupBy(fn ($p) => $p->paid_on->format('Y-m'));
        $orders = Order::query()->where('order_date', '>=', $start->toDateString())->get(['order_date'])
            ->groupBy(fn ($o) => $o->order_date->format('Y-m'));

        $labels = $revenue = $counts = [];
        for ($i = 0; $i < 12; $i++) {
            $month = Carbon::parse($start)->addMonths($i);
            $key = $month->format('Y-m');
            $labels[] = $month->format('M y');
            $revenue[] = round((float) ($payments->get($key)?->sum('amount') ?? 0), 2);
            $counts[] = $orders->get($key)?->count() ?? 0;
        }

        return ['labels' => $labels, 'revenue' => $revenue, 'orders' => $counts];
    }
}
