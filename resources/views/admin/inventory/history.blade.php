@extends('layouts.admin')
@section('title', 'Stock History')

@section('content')
    <x-page-header title="Stock History" subtitle="All stock in, stock out and adjustments." :back="route('admin.inventory.index')" />
    <div class="card">
        <form method="GET" class="flex flex-wrap gap-2 border-b border-beige-100 p-4">
            <select name="type" class="input w-auto"><option value="">All movements</option><option value="in" @selected(request('type') === 'in')>Stock In</option><option value="out" @selected(request('type') === 'out')>Stock Out</option><option value="adjustment" @selected(request('type') === 'adjustment')>Adjustment</option></select>
            <input type="date" name="from" value="{{ request('from') }}" class="input w-auto"><input type="date" name="to" value="{{ request('to') }}" class="input w-auto">
            <button class="btn btn-dark">Filter</button>
        </form>
        @if($movements->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Date</th><th>Item</th><th>Type</th><th class="text-right">Qty</th><th class="text-right">Balance</th><th>Reference</th><th>By</th></tr></thead>
                <tbody>
                    @foreach($movements as $m)
                        <tr>
                            <td>{{ $m->created_at->format('d M Y') }}</td>
                            <td>@if($m->item)<a href="{{ route('admin.inventory.show', $m->item) }}" class="font-medium hover:text-blush-700">{{ $m->item->name }}</a>@endif</td>
                            <td><x-badge :color="['in' => 'emerald', 'out' => 'rose', 'adjustment' => 'sky'][$m->type->value]">{{ $m->type->label() }}</x-badge></td>
                            <td class="text-right">{{ (float) $m->quantity }} {{ $m->item?->unit }}</td>
                            <td class="text-right">{{ (float) $m->balance_after }}</td>
                            <td>{{ $m->reference ?: '—' }}</td>
                            <td class="text-ink-500">{{ $m->user?->name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $movements->links() }}</div>
        @else
            <x-empty-state icon="history" title="No stock movements found" />
        @endif
    </div>
@endsection
