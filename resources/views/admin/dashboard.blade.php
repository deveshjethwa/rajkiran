@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
    @php $u = auth()->user(); @endphp
    <x-page-header :title="'Namaste, '.\Illuminate\Support\Str::before($u->name, ' ').' 🌸'" :subtitle="now()->format('l, d F Y').' — here is how the boutique is doing.'">
        @if($u->hasPermission('customers'))<a href="{{ route('admin.customers.create') }}" class="btn btn-outline"><x-icon name="user-plus" /> Customer</a>@endif
        @if($u->hasPermission('appointments'))<a href="{{ route('admin.appointments.create') }}" class="btn btn-outline"><x-icon name="calendar-plus" /> Appointment</a>@endif
        @if($u->hasPermission('orders'))<a href="{{ route('admin.orders.create') }}" class="btn btn-primary"><x-icon name="plus" /> New Order</a>@endif
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Revenue" :value="\App\Support\Money::format($stats['revenue'])" icon="indian-rupee" tone="gold" :hint="'This month: '.\App\Support\Money::format($stats['monthly_revenue'])" :href="$u->hasPermission('reports') ? route('admin.reports.index', ['type' => 'monthly-sales']) : null" />
        <x-stat-card label="Outstanding" :value="\App\Support\Money::format($stats['outstanding'])" icon="wallet" tone="rose" :href="$u->hasPermission('payments') ? route('admin.reports.index', ['type' => 'outstanding']) : null" hint="Balance to collect" />
        <x-stat-card label="Total Orders" :value="number_format($stats['orders'])" icon="shopping-bag" tone="blush" :href="route('admin.orders.index')" :hint="$stats['customers'].' customers'" />
        <x-stat-card label="Monthly Revenue" :value="\App\Support\Money::format($stats['monthly_revenue'])" icon="chart-line" tone="emerald" :hint="now()->format('F Y')" />
    </div>

    <div class="mt-4 grid grid-cols-2 gap-4 md:grid-cols-4 xl:grid-cols-8">
        @foreach([
            ['Customers', $stats['customers'], 'users', route('admin.customers.index')],
            ['Pending', $stats['pending'], 'hourglass', route('admin.orders.index', ['status' => 'pending'])],
            ['Confirmed', $stats['confirmed'], 'badge-check', route('admin.orders.index', ['status' => 'confirmed'])],
            ['In Stitching', $stats['stitching'], 'scissors', route('admin.orders.index', ['filter' => 'open'])],
            ['Ready', $stats['ready'], 'package', route('admin.orders.index', ['status' => 'ready_for_delivery'])],
            ['Delivered', $stats['delivered'], 'circle-check', route('admin.orders.index', ['status' => 'delivered'])],
            ['Today Appts', $stats['today_appointments'], 'calendar-days', route('admin.appointments.index', ['date' => today()->toDateString(), 'view' => 'all'])],
            ['Today Delivery', $stats['today_deliveries'], 'truck', route('admin.orders.index', ['filter' => 'today'])],
        ] as [$label, $value, $icon, $href])
            <a href="{{ $href }}" class="card group p-4 transition hover:-translate-y-0.5 hover:shadow-soft">
                <x-icon :name="$icon" class="h-5 w-5 text-blush-600" />
                <p class="mt-3 font-display text-3xl font-semibold text-ink-900">{{ number_format($value) }}</p>
                <p class="text-[11px] uppercase tracking-[0.14em] text-ink-400">{{ $label }}</p>
            </a>
        @endforeach
    </div>

    @if($stats['low_stock'] > 0 && $u->hasPermission('inventory'))
        <a href="{{ route('admin.inventory.index', ['low' => 1]) }}" class="mt-4 flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-800">
            <x-icon name="triangle-alert" class="h-5 w-5" /> {{ $stats['low_stock'] }} inventory item(s) are running low on stock. <span class="ml-auto font-medium underline">Review</span>
        </a>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header"><h2 class="card-title">Revenue &amp; Orders</h2><span class="text-xs text-ink-400">Last 12 months</span></div>
            <div class="card-body h-80">
                @php
                    $revenueChart = ['type' => 'bar', 'money' => false, 'labels' => $chart['labels'], 'datasets' => [
                        ['label' => 'Revenue (₹)', 'data' => $chart['revenue'], 'type' => 'line', 'yAxisID' => 'y', 'fill' => true, 'borderColor' => '#a94b58', 'backgroundColor' => 'rgba(169,75,88,0.10)', 'order' => 1],
                        ['label' => 'Orders', 'data' => $chart['orders'], 'yAxisID' => 'y1', 'backgroundColor' => '#ecd8a4', 'order' => 2],
                    ]];
                @endphp
                <canvas data-chart='@json($revenueChart)'></canvas>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Orders by Status</h2></div>
            <div class="card-body h-80">
                @if($statusCounts->sum() > 0)
                    <canvas data-chart="{{ json_encode(['type' => 'doughnut', 'labels' => $statusCounts->filter()->keys(), 'datasets' => [['data' => $statusCounts->filter()->values()]]]) }}"></canvas>
                @else
                    <x-empty-state icon="chart-bar" title="No orders yet" message="Charts appear once you create orders." />
                @endif
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        {{-- Overdue --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title flex items-center gap-2">Overdue Orders @if($overdueOrders->isNotEmpty())<x-badge color="rose">{{ $overdueOrders->count() }}</x-badge>@endif</h2><a href="{{ route('admin.orders.index', ['filter' => 'overdue']) }}" class="text-sm text-blush-700 hover:underline">View all</a></div>
            @forelse($overdueOrders as $order)
                <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-3 border-b border-beige-100 px-5 py-3 last:border-0 hover:bg-rose-50/40">
                    <div class="min-w-0"><p class="font-medium">{{ $order->order_number }} · {{ $order->customer?->name }}</p><p class="text-xs text-ink-400">{{ $order->tailor?->name ?? 'Unassigned' }}</p></div>
                    <div class="text-right"><x-status-badge :status="$order->status" /><p class="mt-1 text-xs text-rose-600">Due {{ $order->delivery_date->format('d M') }} ({{ $order->delivery_date->diffForHumans() }})</p></div>
                </a>
            @empty
                <x-empty-state icon="circle-check" title="No overdue orders" message="Everything is on schedule." class="py-8" />
            @endforelse
        </div>

        {{-- Upcoming deliveries --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Upcoming Deliveries</h2><span class="text-xs text-ink-400">Next 7 days</span></div>
            @forelse($upcomingDeliveries as $order)
                <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-3 border-b border-beige-100 px-5 py-3 last:border-0 hover:bg-cream-50">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 flex-col items-center justify-center rounded-xl bg-blush-50 leading-none text-blush-700"><span class="text-[10px] uppercase">{{ $order->delivery_date->format('M') }}</span><span class="font-display text-lg font-semibold">{{ $order->delivery_date->format('d') }}</span></span>
                        <div><p class="font-medium">{{ $order->customer?->name }}</p><p class="text-xs text-ink-400">{{ $order->order_number }}</p></div>
                    </div>
                    <x-status-badge :status="$order->status" />
                </a>
            @empty
                <x-empty-state icon="truck" title="No deliveries this week" class="py-8" />
            @endforelse
        </div>

        {{-- Recent orders --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Recent Orders</h2><a href="{{ route('admin.orders.index') }}" class="text-sm text-blush-700 hover:underline">View all</a></div>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        @forelse($recentOrders as $order)
                            <tr class="cursor-pointer" onclick="location.href='{{ route('admin.orders.show', $order) }}'">
                                <td><p class="font-medium">{{ $order->order_number }}</p><p class="text-xs text-ink-400">{{ $order->customer?->name }}</p></td>
                                <td><x-status-badge :status="$order->status" /></td>
                                <td class="text-right font-medium">@money($order->total)</td>
                            </tr>
                        @empty
                            <tr><td><x-empty-state icon="shopping-bag" title="No orders yet" class="py-6"><a href="{{ route('admin.orders.create') }}" class="btn btn-primary btn-sm">Create first order</a></x-empty-state></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Appointments --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Upcoming Appointments</h2><a href="{{ route('admin.appointments.calendar') }}" class="text-sm text-blush-700 hover:underline">Calendar</a></div>
            @forelse($upcomingAppointments as $appointment)
                <a href="{{ route('admin.appointments.show', $appointment) }}" class="flex items-center justify-between gap-3 border-b border-beige-100 px-5 py-3 last:border-0 hover:bg-cream-50">
                    <div><p class="font-medium">{{ $appointment->name }}</p><p class="text-xs text-ink-400">{{ $appointment->purpose }} · {{ $appointment->appointment_date->isToday() ? 'Today' : $appointment->appointment_date->format('D, d M') }} at {{ $appointment->timeLabel() }}</p></div>
                    <x-badge :color="$appointment->status->color()">{{ $appointment->status->label() }}</x-badge>
                </a>
            @empty
                <x-empty-state icon="calendar-days" title="No upcoming appointments" class="py-8" />
            @endforelse
        </div>

        {{-- Recent payments --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Recent Payments</h2><a href="{{ route('admin.payments.index') }}" class="text-sm text-blush-700 hover:underline">View all</a></div>
            @forelse($recentPayments as $payment)
                <div class="flex items-center justify-between gap-3 border-b border-beige-100 px-5 py-3 last:border-0">
                    <div><p class="font-medium">{{ $payment->customer?->name }}</p><p class="text-xs text-ink-400">{{ $payment->receipt_number }} · {{ $payment->method->label() }} · {{ $payment->paid_on->format('d M') }}</p></div>
                    <p class="font-display text-xl font-semibold text-emerald-700">+@money($payment->amount)</p>
                </div>
            @empty
                <x-empty-state icon="wallet" title="No payments yet" class="py-8" />
            @endforelse
        </div>

        {{-- Recent customers --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">New Customers</h2><a href="{{ route('admin.customers.index') }}" class="text-sm text-blush-700 hover:underline">View all</a></div>
            @forelse($recentCustomers as $customer)
                <a href="{{ route('admin.customers.show', $customer) }}" class="flex items-center gap-3 border-b border-beige-100 px-5 py-3 last:border-0 hover:bg-cream-50">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-blush-100 to-gold-100 font-medium text-blush-700">{{ mb_substr($customer->name, 0, 1) }}</span>
                    <div class="min-w-0 flex-1"><p class="font-medium">{{ $customer->name }}</p><p class="text-xs text-ink-400">{{ $customer->customer_code }} · {{ $customer->phone }}</p></div>
                    <span class="text-xs text-ink-400">{{ $customer->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <x-empty-state icon="users" title="No customers yet" class="py-8" />
            @endforelse
        </div>
    </div>
@endsection
