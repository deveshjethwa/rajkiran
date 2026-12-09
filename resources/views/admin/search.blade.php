@extends('layouts.admin')
@section('title', 'Search')

@section('content')
    <x-page-header title="Search results" :subtitle="$term ? 'for “'.$term.'”' : 'Type in the search bar above.'" />
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card">
            <div class="card-header"><h2 class="card-title">Customers</h2></div>
            @forelse($customers as $c)
                <a href="{{ route('admin.customers.show', $c) }}" class="flex justify-between border-b border-beige-100 px-5 py-3 last:border-0 hover:bg-cream-50"><span class="font-medium">{{ $c->name }}</span><span class="text-sm text-ink-400">{{ $c->phone }} · {{ $c->customer_code }}</span></a>
            @empty
                <p class="px-5 py-6 text-sm text-ink-400">No matching customers.</p>
            @endforelse
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title">Orders</h2></div>
            @forelse($orders as $o)
                <a href="{{ route('admin.orders.show', $o) }}" class="flex items-center justify-between border-b border-beige-100 px-5 py-3 last:border-0 hover:bg-cream-50"><span><span class="font-medium">{{ $o->order_number }}</span> <span class="text-sm text-ink-400">{{ $o->customer?->name }}</span></span><x-status-badge :status="$o->status" /></a>
            @empty
                <p class="px-5 py-6 text-sm text-ink-400">No matching orders.</p>
            @endforelse
        </div>
    </div>
@endsection
