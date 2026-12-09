@extends('layouts.admin')
@section('title', 'Reports')

@section('content')
    <x-page-header title="Reports & Analytics" :subtitle="$report['title'].' · '.$report['subtitle']">
        <a href="{{ route('admin.reports.export', [$type, 'pdf'] + request()->except('type')) }}" class="btn btn-outline"><x-icon name="file-text" /> PDF</a>
        <a href="{{ route('admin.reports.export', [$type, 'xlsx'] + request()->except('type')) }}" class="btn btn-primary"><x-icon name="download" /> Excel</a>
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-4">
        <nav class="card self-start p-2">
            @foreach($types as $key => $label)
                <a href="{{ route('admin.reports.index', ['type' => $key] + request()->only(['from', 'to', 'year'])) }}" @class(['side-link', 'active' => $type === $key])>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="space-y-6 xl:col-span-3">
            <form method="GET" class="card flex flex-wrap items-end gap-3 p-4">
                <input type="hidden" name="type" value="{{ $type }}">
                @if($type === 'monthly-sales')
                    <div><label class="label">Year</label><select name="year" class="input">@for($y = now()->year; $y >= now()->year - 6; $y--)<option value="{{ $y }}" @selected($filters['year'] == $y)>{{ $y }}</option>@endfor</select></div>
                @elseif(! in_array($type, ['yearly-sales', 'outstanding', 'pending-orders']))
                    <div><label class="label">From</label><input type="date" name="from" value="{{ $filters['from'] }}" class="input"></div>
                    <div><label class="label">To</label><input type="date" name="to" value="{{ $filters['to'] }}" class="input"></div>
                    <div class="flex gap-1">
                        @foreach(['Today' => [today(), today()], 'This month' => [now()->startOfMonth(), today()], 'Last month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()], 'This FY' => [now()->month >= 4 ? now()->startOfYear()->addMonths(3) : now()->subYear()->startOfYear()->addMonths(3), today()]] as $label => [$f, $t])
                            <a href="{{ request()->fullUrlWithQuery(['from' => $f->toDateString(), 'to' => $t->toDateString()]) }}" class="btn btn-ghost btn-sm">{{ $label }}</a>
                        @endforeach
                    </div>
                @endif
                @if(in_array($type, ['orders', 'customers', 'payments', 'outstanding', 'pending-orders', 'delivered-orders', 'cancelled-orders']))
                    <div class="min-w-48 flex-1"><label class="label">Search</label><input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Customer, order #…"></div>
                @endif
                @if($type === 'orders')
                    <div><label class="label">Status</label><select name="status" class="input"><option value="">All</option>@foreach($statuses as $v => $l)<option value="{{ $v }}" @selected($filters['status'] === $v)>{{ $l }}</option>@endforeach</select></div>
                @endif
                <button class="btn btn-dark"><x-icon name="filter" /> Apply</button>
            </form>

            @if(in_array($type, ['daily-sales', 'monthly-sales', 'yearly-sales', 'categories']) && count($report['rows']))
                <div class="card p-5"><div class="h-72">
                    @if($type === 'categories')
                        <canvas data-chart="{{ json_encode(['type' => 'bar', 'labels' => collect($report['rows'])->pluck('category'), 'datasets' => [['label' => 'Garments', 'data' => collect($report['rows'])->pluck('quantity')]]]) }}"></canvas>
                    @else
                        <canvas data-chart="{{ json_encode(['type' => 'bar', 'money' => true, 'labels' => collect($report['rows'])->pluck('period')->map(fn ($p) => \Illuminate\Support\Str::before($p, ' (')), 'datasets' => [['label' => 'Order value', 'data' => collect($report['rows'])->pluck('order_value')], ['label' => 'Collected', 'data' => collect($report['rows'])->pluck('collected'), 'backgroundColor' => '#a94b58']]]) }}"></canvas>
                    @endif
                </div></div>
            @endif

            <div class="card">
                @if(count($report['rows']))
                    <div class="table-wrap"><table class="table">
                        <thead><tr>@foreach($report['columns'] as $key => $label)<th class="{{ in_array($key, $report['money']) || is_numeric($report['rows'][0][$key] ?? null) ? 'text-right' : '' }}">{{ $label }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach($report['rows'] as $row)
                                <tr>@foreach($report['columns'] as $key => $label)<td class="{{ in_array($key, $report['money']) || is_numeric($row[$key] ?? null) ? 'text-right' : '' }}">{{ in_array($key, $report['money']) ? \App\Support\Money::format($row[$key] ?? 0) : ($row[$key] ?? '') }}</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-cream-100 font-medium">
                            <tr>@foreach($report['columns'] as $key => $label)<td class="px-4 py-3 {{ in_array($key, $report['money']) || is_numeric($report['totals'][$key] ?? null) ? 'text-right' : '' }}">{{ isset($report['totals'][$key]) ? (in_array($key, $report['money']) ? \App\Support\Money::format($report['totals'][$key]) : $report['totals'][$key]) : '' }}</td>@endforeach</tr>
                        </tfoot>
                    </table></div>
                @else
                    <x-empty-state icon="chart-bar" title="No data for this period" message="Try a different date range." />
                @endif
            </div>
        </div>
    </div>
@endsection
