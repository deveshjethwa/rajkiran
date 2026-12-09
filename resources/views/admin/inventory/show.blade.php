@extends('layouts.admin')
@section('title', $item->name)

@section('content')
    <x-page-header :title="$item->name" :subtitle="$item->sku.' · '.$item->category->label()" :back="route('admin.inventory.index')">
        <a href="{{ route('admin.inventory.edit', $item) }}" class="btn btn-outline"><x-icon name="pencil" /> Edit</a>
        <x-delete-button :url="route('admin.inventory.destroy', $item)" label="Delete" confirm="The item and its full stock history will be deleted." />
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6">
            <div class="card p-6 text-center">
                <p class="label">Current stock</p>
                <p class="font-display text-5xl font-semibold {{ $item->isLowStock() ? 'text-rose-600' : 'text-ink-900' }}">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }} <span class="text-xl text-ink-400">{{ $item->unit }}</span></p>
                @if($item->isLowStock())<x-badge color="rose" class="mt-2">Low stock (min {{ (float) $item->min_quantity }})</x-badge>@endif
                <p class="mt-3 text-sm text-ink-500">Value: @money($item->stockValue()) · @money($item->purchase_price) / {{ $item->unit }}</p>
            </div>
            <div class="card" x-data="{ type: 'in' }">
                <div class="card-header"><h2 class="card-title">Stock movement</h2></div>
                <form method="POST" action="{{ route('admin.inventory.movements', $item) }}" data-ajax class="card-body space-y-4">
                    @csrf
                    <div class="grid grid-cols-3 gap-1 rounded-full bg-cream-100 p-1 text-sm">
                        @foreach(['in' => 'Stock In', 'out' => 'Stock Out', 'adjustment' => 'Set to'] as $v => $l)
                            <label class="cursor-pointer rounded-full py-1.5 text-center" :class="type === '{{ $v }}' ? 'bg-white shadow font-medium' : 'text-ink-500'"><input type="radio" name="type" value="{{ $v }}" x-model="type" class="sr-only">{{ $l }}</label>
                        @endforeach
                    </div>
                    <x-input name="quantity" type="number" step="0.01" min="0" label="Quantity" required />
                    <div x-show="type === 'in'" class="space-y-4">
                        <x-input name="unit_price" type="number" step="0.01" min="0" label="Purchase price / unit" :value="(float) $item->purchase_price" />
                        <x-select name="supplier_id" label="Supplier" :options="$suppliers->pluck('name', 'id')" :value="$item->supplier_id" placeholder="—" />
                    </div>
                    <x-input name="reference" label="Reference" placeholder="Bill no. / order no." />
                    <x-textarea name="notes" label="Notes" rows="2" />
                    <button class="btn btn-primary w-full">Save movement</button>
                </form>
            </div>
            <div class="card p-5 text-sm">
                <dl class="space-y-2">
                    <div class="flex justify-between"><dt class="text-ink-400">Supplier</dt><dd>{{ $item->supplier?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-400">Colour</dt><dd>{{ $item->color ?: '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-400">Location</dt><dd>{{ $item->location ?: '—' }}</dd></div>
                </dl>
                @if($item->notes)<p class="mt-3 text-ink-500">{{ $item->notes }}</p>@endif
            </div>
        </div>
        <div class="card xl:col-span-2">
            <div class="card-header"><h2 class="card-title">Stock history</h2></div>
            @if($movements->isNotEmpty())
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Date</th><th>Type</th><th class="text-right">Qty</th><th class="text-right">Balance</th><th>Reference</th><th>By</th></tr></thead>
                    <tbody>
                        @foreach($movements as $m)
                            <tr>
                                <td>{{ $m->created_at->format('d M Y, g:i A') }}</td>
                                <td><x-badge :color="['in' => 'emerald', 'out' => 'rose', 'adjustment' => 'sky'][$m->type->value]">{{ $m->type->label() }}</x-badge></td>
                                <td class="text-right font-medium {{ (float) $m->quantity < 0 || $m->type === \App\Enums\StockMovementType::Out ? 'text-rose-600' : 'text-emerald-700' }}">{{ $m->type === \App\Enums\StockMovementType::Out ? '-' : ((float) $m->quantity > 0 ? '+' : '') }}{{ (float) $m->quantity }}</td>
                                <td class="text-right">{{ (float) $m->balance_after }}</td>
                                <td><p>{{ $m->reference ?: '—' }}</p><p class="text-xs text-ink-400">{{ $m->supplier?->name }} {{ $m->notes }}</p></td>
                                <td class="text-ink-500">{{ $m->user?->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
                <div class="border-t border-beige-100 p-4">{{ $movements->links() }}</div>
            @else
                <x-empty-state icon="history" title="No stock movements yet" />
            @endif
        </div>
    </div>
@endsection
