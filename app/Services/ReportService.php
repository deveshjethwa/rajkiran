<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds tabular reports. Each report returns a uniform structure so it can be
 * rendered on screen and exported to PDF or Excel with the same code.
 */
class ReportService
{
    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'daily-sales' => 'Daily Sales',
        'monthly-sales' => 'Monthly Sales',
        'yearly-sales' => 'Yearly Sales',
        'customers' => 'Customer Report',
        'orders' => 'Order Report',
        'pending-orders' => 'Pending Orders',
        'delivered-orders' => 'Delivered Orders',
        'cancelled-orders' => 'Cancelled Orders',
        'payments' => 'Payment Report',
        'outstanding' => 'Outstanding Payments',
        'categories' => 'Popular Garment Categories',
        'staff' => 'Staff Performance',
    ];

    /**
     * @param  array{from?: string|null, to?: string|null, year?: int|string|null, search?: string|null, status?: string|null}  $filters
     * @return array{title: string, subtitle: string, columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    public function build(string $type, array $filters): array
    {
        $from = Carbon::parse($filters['from'] ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? now())->endOfDay();
        $search = $filters['search'] ?? null;

        $report = match ($type) {
            'daily-sales' => $this->dailySales($from, $to),
            'monthly-sales' => $this->monthlySales((int) ($filters['year'] ?? now()->year)),
            'yearly-sales' => $this->yearlySales(),
            'customers' => $this->customers($from, $to, $search),
            'orders' => $this->orders($from, $to, $search, $filters['status'] ?? null),
            'pending-orders' => $this->orders($from, $to, $search, 'open'),
            'delivered-orders' => $this->orders($from, $to, $search, OrderStatus::Delivered->value, 'delivered_at'),
            'cancelled-orders' => $this->orders($from, $to, $search, OrderStatus::Cancelled->value),
            'payments' => $this->payments($from, $to, $search),
            'outstanding' => $this->outstanding($search),
            'categories' => $this->categories($from, $to),
            'staff' => $this->staff($from, $to),
        };

        $subtitle = match ($type) {
            'monthly-sales' => 'Year '.($filters['year'] ?? now()->year),
            'yearly-sales' => 'All years',
            'outstanding', 'pending-orders' => 'As on '.now()->format('d M Y'),
            default => $from->format('d M Y').' to '.$to->format('d M Y'),
        };

        return ['title' => self::TYPES[$type], 'subtitle' => $subtitle, ...$report];
    }

    /**
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function dailySales(Carbon $from, Carbon $to): array
    {
        $orders = Order::query()->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', '!=', OrderStatus::Cancelled->value)->get(['order_date', 'total'])
            ->groupBy(fn ($o) => $o->order_date->toDateString());
        $payments = Payment::query()->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])->get(['paid_on', 'amount'])
            ->groupBy(fn ($p) => $p->paid_on->toDateString());

        $rows = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $key = $day->toDateString();
            $rows[] = [
                'period' => $day->format('d M Y (D)'),
                'orders' => $orders->get($key)?->count() ?? 0,
                'order_value' => round((float) ($orders->get($key)?->sum('total') ?? 0), 2),
                'collected' => round((float) ($payments->get($key)?->sum('amount') ?? 0), 2),
            ];
        }

        return $this->salesResult($rows, 'Date');
    }

    /**
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function monthlySales(int $year): array
    {
        $orders = Order::query()->whereYear('order_date', $year)->where('status', '!=', OrderStatus::Cancelled->value)->get(['order_date', 'total'])
            ->groupBy(fn ($o) => $o->order_date->month);
        $payments = Payment::query()->whereYear('paid_on', $year)->get(['paid_on', 'amount'])->groupBy(fn ($p) => $p->paid_on->month);

        $rows = [];
        foreach (range(1, 12) as $month) {
            $rows[] = [
                'period' => Carbon::create($year, $month)->format('F Y'),
                'orders' => $orders->get($month)?->count() ?? 0,
                'order_value' => round((float) ($orders->get($month)?->sum('total') ?? 0), 2),
                'collected' => round((float) ($payments->get($month)?->sum('amount') ?? 0), 2),
            ];
        }

        return $this->salesResult($rows, 'Month');
    }

    /**
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function yearlySales(): array
    {
        $orders = Order::query()->where('status', '!=', OrderStatus::Cancelled->value)->get(['order_date', 'total'])->groupBy(fn ($o) => $o->order_date->year);
        $payments = Payment::query()->get(['paid_on', 'amount'])->groupBy(fn ($p) => $p->paid_on->year);
        $years = $orders->keys()->merge($payments->keys())->unique()->sortDesc();

        $rows = $years->map(fn ($year) => [
            'period' => (string) $year,
            'orders' => $orders->get($year)?->count() ?? 0,
            'order_value' => round((float) ($orders->get($year)?->sum('total') ?? 0), 2),
            'collected' => round((float) ($payments->get($year)?->sum('amount') ?? 0), 2),
        ])->values()->all();

        return $this->salesResult($rows, 'Year');
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function salesResult(array $rows, string $periodLabel): array
    {
        $collection = collect($rows);

        return [
            'columns' => ['period' => $periodLabel, 'orders' => 'Orders', 'order_value' => 'Order Value', 'collected' => 'Payments Collected'],
            'money' => ['order_value', 'collected'],
            'rows' => $rows,
            'totals' => ['period' => 'Total', 'orders' => $collection->sum('orders'), 'order_value' => round($collection->sum('order_value'), 2), 'collected' => round($collection->sum('collected'), 2)],
        ];
    }

    /**
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function customers(Carbon $from, Carbon $to, ?string $search): array
    {
        $customers = Customer::query()->search($search)
            ->withCount(['orders' => fn ($q) => $q->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])])
            ->withSum(['orders as order_value' => fn ($q) => $q->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])->where('status', '!=', OrderStatus::Cancelled->value)], 'total')
            ->withSum(['orders as outstanding' => fn ($q) => $q->where('status', '!=', OrderStatus::Cancelled->value)], 'balance')
            ->orderByDesc('order_value')->get();

        $rows = $customers->map(fn (Customer $c) => [
            'code' => $c->customer_code,
            'name' => $c->name,
            'phone' => $c->phone,
            'since' => $c->created_at->format('d M Y'),
            'orders' => $c->orders_count,
            'order_value' => round((float) $c->order_value, 2),
            'outstanding' => round((float) $c->outstanding, 2),
        ])->all();

        return [
            'columns' => ['code' => 'Customer ID', 'name' => 'Name', 'phone' => 'Phone', 'since' => 'Customer Since', 'orders' => 'Orders (period)', 'order_value' => 'Order Value (period)', 'outstanding' => 'Outstanding'],
            'money' => ['order_value', 'outstanding'],
            'rows' => $rows,
            'totals' => ['code' => 'Total', 'name' => count($rows).' customers', 'orders' => collect($rows)->sum('orders'), 'order_value' => round(collect($rows)->sum('order_value'), 2), 'outstanding' => round(collect($rows)->sum('outstanding'), 2)],
        ];
    }

    /**
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function orders(Carbon $from, Carbon $to, ?string $search, ?string $status, string $dateColumn = 'order_date'): array
    {
        $query = Order::query()->with(['customer', 'tailor'])->search($search);

        if ($status === 'open') {
            $query->open();
        } else {
            $query->whereBetween($dateColumn, [$from->copy()->startOfDay(), $to])
                ->when($status, fn ($q) => $q->where('status', $status));
        }

        $orders = $query->orderByDesc('order_date')->get();

        $rows = $orders->map(fn (Order $o) => [
            'order_number' => $o->order_number,
            'date' => $o->order_date->format('d M Y'),
            'customer' => $o->customer?->name,
            'status' => $o->status->label(),
            'delivery' => $o->delivery_date?->format('d M Y') ?? '-',
            'tailor' => $o->tailor?->name ?? '-',
            'total' => (float) $o->total,
            'paid' => (float) $o->paid_amount,
            'balance' => (float) $o->balance,
        ])->all();

        $c = collect($rows);

        return [
            'columns' => ['order_number' => 'Order #', 'date' => 'Order Date', 'customer' => 'Customer', 'status' => 'Status', 'delivery' => 'Delivery', 'tailor' => 'Tailor', 'total' => 'Total', 'paid' => 'Paid', 'balance' => 'Balance'],
            'money' => ['total', 'paid', 'balance'],
            'rows' => $rows,
            'totals' => ['order_number' => 'Total', 'customer' => count($rows).' orders', 'total' => round($c->sum('total'), 2), 'paid' => round($c->sum('paid'), 2), 'balance' => round($c->sum('balance'), 2)],
        ];
    }

    /**
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function payments(Carbon $from, Carbon $to, ?string $search): array
    {
        $payments = Payment::query()->with(['customer', 'order', 'receiver'])
            ->whereBetween('paid_on', [$from->toDateString(), $to->toDateString()])
            ->when($search, fn ($q) => $q->where(fn ($w) => $w->where('receipt_number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->search($search))
                ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', "%{$search}%"))))
            ->orderByDesc('paid_on')->orderByDesc('id')->get();

        $rows = $payments->map(fn (Payment $p) => [
            'receipt' => $p->receipt_number,
            'date' => $p->paid_on->format('d M Y'),
            'customer' => $p->customer?->name,
            'order' => $p->order?->order_number,
            'method' => $p->method->label(),
            'reference' => $p->reference ?? '-',
            'amount' => (float) $p->amount,
        ])->all();

        $byMethod = $payments->groupBy(fn ($p) => $p->method->label())->map(fn (Collection $g) => Money::format($g->sum('amount')))->map(fn ($v, $k) => "{$k}: {$v}")->implode(' | ');

        return [
            'columns' => ['receipt' => 'Receipt #', 'date' => 'Date', 'customer' => 'Customer', 'order' => 'Order #', 'method' => 'Method', 'reference' => 'Reference', 'amount' => 'Amount'],
            'money' => ['amount'],
            'rows' => $rows,
            'totals' => ['receipt' => 'Total', 'customer' => $byMethod, 'amount' => round(collect($rows)->sum('amount'), 2)],
        ];
    }

    /**
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function outstanding(?string $search): array
    {
        $orders = Order::query()->with('customer')->search($search)
            ->where('status', '!=', OrderStatus::Cancelled->value)->where('balance', '>', 0)
            ->orderBy('delivery_date')->get();

        $rows = $orders->map(fn (Order $o) => [
            'order_number' => $o->order_number,
            'customer' => $o->customer?->name,
            'phone' => $o->customer?->phone,
            'status' => $o->status->label(),
            'delivery' => $o->delivery_date?->format('d M Y') ?? '-',
            'total' => (float) $o->total,
            'paid' => (float) $o->paid_amount,
            'balance' => (float) $o->balance,
        ])->all();

        $c = collect($rows);

        return [
            'columns' => ['order_number' => 'Order #', 'customer' => 'Customer', 'phone' => 'Phone', 'status' => 'Status', 'delivery' => 'Delivery', 'total' => 'Total', 'paid' => 'Paid', 'balance' => 'Balance Due'],
            'money' => ['total', 'paid', 'balance'],
            'rows' => $rows,
            'totals' => ['order_number' => 'Total', 'customer' => count($rows).' orders', 'total' => round($c->sum('total'), 2), 'paid' => round($c->sum('paid'), 2), 'balance' => round($c->sum('balance'), 2)],
        ];
    }

    /**
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function categories(Carbon $from, Carbon $to): array
    {
        $items = OrderItem::query()->with('category')
            ->whereHas('order', fn ($q) => $q->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])->where('status', '!=', OrderStatus::Cancelled->value))
            ->get();

        $rows = $items->groupBy(fn (OrderItem $i) => $i->category?->name ?? 'Uncategorised')
            ->map(fn (Collection $group, string $name) => [
                'category' => $name,
                'orders' => $group->pluck('order_id')->unique()->count(),
                'quantity' => $group->sum('quantity'),
                'revenue' => round((float) $group->sum('line_total'), 2),
            ])->sortByDesc('quantity')->values()->all();

        $c = collect($rows);

        return [
            'columns' => ['category' => 'Garment Category', 'orders' => 'Orders', 'quantity' => 'Garments', 'revenue' => 'Item Revenue'],
            'money' => ['revenue'],
            'rows' => $rows,
            'totals' => ['category' => 'Total', 'orders' => $items->pluck('order_id')->unique()->count(), 'quantity' => $c->sum('quantity'), 'revenue' => round($c->sum('revenue'), 2)],
        ];
    }

    /**
     * @return array{columns: array<string, string>, money: list<string>, rows: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    protected function staff(Carbon $from, Carbon $to): array
    {
        $staff = User::query()->where('role', Role::Staff->value)->orderBy('name')->get();
        $orders = Order::query()->whereNotNull('assigned_to')
            ->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
            ->get(['assigned_to', 'status', 'delivery_date', 'delivered_at', 'total'])
            ->groupBy('assigned_to');

        $rows = $staff->map(function (User $user) use ($orders) {
            $mine = $orders->get($user->id, collect());
            $delivered = $mine->where('status', OrderStatus::Delivered);
            $onTime = $delivered->filter(fn ($o) => $o->delivery_date && $o->delivered_at && $o->delivered_at->toDateString() <= $o->delivery_date->toDateString())->count();

            return [
                'name' => $user->name,
                'designation' => $user->designation ?? 'Staff',
                'assigned' => $mine->count(),
                'completed' => $delivered->count() + $mine->where('status', OrderStatus::ReadyForDelivery)->count(),
                'in_progress' => $mine->filter(fn ($o) => in_array($o->status, OrderStatus::inProgress(), true))->count(),
                'overdue' => $mine->filter(fn ($o) => $o->isOverdue())->count(),
                'on_time' => $delivered->count() > 0 ? round($onTime / $delivered->count() * 100).'%' : '-',
                'work_value' => round((float) $mine->where('status', '!=', OrderStatus::Cancelled)->sum('total'), 2),
            ];
        })->all();

        $c = collect($rows);

        return [
            'columns' => ['name' => 'Staff', 'designation' => 'Designation', 'assigned' => 'Assigned', 'completed' => 'Completed', 'in_progress' => 'In Progress', 'overdue' => 'Overdue', 'on_time' => 'On-time Delivery', 'work_value' => 'Work Value'],
            'money' => ['work_value'],
            'rows' => $rows,
            'totals' => ['name' => 'Total', 'assigned' => $c->sum('assigned'), 'completed' => $c->sum('completed'), 'in_progress' => $c->sum('in_progress'), 'overdue' => $c->sum('overdue'), 'work_value' => round($c->sum('work_value'), 2)],
        ];
    }
}
