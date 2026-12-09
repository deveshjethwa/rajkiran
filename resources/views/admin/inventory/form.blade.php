@extends('layouts.admin')
@section('title', $item->exists ? 'Edit '.$item->name : 'Add Inventory Item')

@section('content')
    <x-page-header :title="$item->exists ? 'Edit Item' : 'Add Inventory Item'" :back="$item->exists ? route('admin.inventory.show', $item) : route('admin.inventory.index')" />
    <form method="POST" action="{{ $item->exists ? route('admin.inventory.update', $item) : route('admin.inventory.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if($item->exists) @method('PUT') @endif
        <div class="card lg:col-span-2"><div class="card-body grid gap-5 sm:grid-cols-2">
            <x-input name="name" label="Item name" :value="$item->name" required wrapper-class="sm:col-span-2" />
            <x-select name="category" label="Type" :options="$categories" :value="$item->category" required />
            <x-input name="sku" label="SKU" :value="$item->sku" help="Leave blank to auto-generate." />
            <x-select name="supplier_id" label="Supplier" :options="$suppliers->pluck('name', 'id')" :value="$item->supplier_id" placeholder="None" />
            <x-input name="color" label="Colour / shade" :value="$item->color" />
            <x-input name="unit" label="Unit" :value="$item->unit" required list="units" help="metre, pcs, spool, roll, packet…" />
            <datalist id="units"><option value="metre"><option value="pcs"><option value="spool"><option value="roll"><option value="packet"><option value="dozen"><option value="kg"></datalist>
            <x-input name="location" label="Storage location" :value="$item->location" />
            <x-input name="purchase_price" type="number" step="0.01" min="0" label="Purchase price ₹ / unit" :value="$item->purchase_price ?? 0" required />
            <x-input name="min_quantity" type="number" step="0.01" min="0" label="Low-stock alert at" :value="$item->min_quantity ?? 0" required />
            @unless($item->exists)<x-input name="opening_quantity" type="number" step="0.01" min="0" label="Opening stock" value="0" />@endunless
            <x-textarea name="notes" label="Notes" :value="$item->notes" rows="3" wrapper-class="sm:col-span-2" />
        </div></div>
        <div class="space-y-6">
            <div class="card card-body"><x-checkbox name="is_active" label="Active" :checked="$item->is_active" /></div>
            @if($item->exists)<p class="text-sm text-ink-500">Stock quantity is changed only through stock in / out entries so the history stays accurate.</p>@endif
            <button class="btn btn-primary btn-lg w-full"><x-icon name="save" /> Save item</button>
        </div>
    </form>
@endsection
