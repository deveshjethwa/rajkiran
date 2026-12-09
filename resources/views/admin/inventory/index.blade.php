@extends('layouts.admin')
@section('title', 'Inventory')

@section('content')
    <x-page-header title="Inventory" subtitle="Fabrics, threads, buttons, zippers, lace, lining and accessories.">
        <a href="{{ route('admin.inventory.history') }}" class="btn btn-outline"><x-icon name="history" /> Stock history</a>
        <a href="{{ route('admin.inventory.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add Item</a>
    </x-page-header>
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Items" :value="$items->total()" icon="boxes" />
        <x-stat-card label="Stock value" :value="\App\Support\Money::format($stockValue)" icon="indian-rupee" tone="gold" />
        <x-stat-card label="Low stock" :value="$lowCount" icon="package-x" tone="rose" :href="route('admin.inventory.index', ['low' => 1])" />
    </div>
    <div class="card">
        <div class="border-b border-beige-100 p-4">
            <x-search-bar placeholder="Name, SKU or colour…">
                <select name="category" class="input w-auto"><option value="">All types</option>@foreach($categories as $v => $l)<option value="{{ $v }}" @selected(request('category') === $v)>{{ $l }}</option>@endforeach</select>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="low" value="1" class="checkbox" @checked(request('low'))> Low stock only</label>
            </x-search-bar>
        </div>
        @if($items->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Item</th><th>Type</th><th>Supplier</th><th class="text-right">In stock</th><th class="text-right">Min</th><th class="text-right">Price</th><th class="text-center">Active</th><th></th></tr></thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td><a href="{{ route('admin.inventory.show', $item) }}" class="font-medium hover:text-blush-700">{{ $item->name }}</a><p class="text-xs text-ink-400">{{ $item->sku }} @if($item->color)· {{ $item->color }}@endif</p></td>
                            <td>{{ $item->category->label() }}</td>
                            <td class="text-ink-500">{{ $item->supplier?->name ?? '—' }}</td>
                            <td class="text-right font-medium {{ $item->isLowStock() ? 'text-rose-600' : '' }}">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }} {{ $item->unit }} @if($item->isLowStock())<x-icon name="triangle-alert" class="inline h-3.5 w-3.5" />@endif</td>
                            <td class="text-right text-ink-400">{{ rtrim(rtrim(number_format((float) $item->min_quantity, 2), '0'), '.') }}</td>
                            <td class="text-right">@money($item->purchase_price)</td>
                            <td class="text-center"><x-toggle :url="route('admin.toggle', ['inventory', $item->id])" :checked="$item->is_active" /></td>
                            <td class="text-right whitespace-nowrap"><a href="{{ route('admin.inventory.show', $item) }}" class="btn btn-outline btn-sm">Stock in / out</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $items->links() }}</div>
        @else
            <x-empty-state icon="boxes" title="No inventory items"><a href="{{ route('admin.inventory.create') }}" class="btn btn-primary">Add item</a></x-empty-state>
        @endif
    </div>
@endsection
