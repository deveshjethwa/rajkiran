@extends('layouts.admin')
@section('title', 'Suppliers')

@section('content')
    <x-page-header title="Suppliers">
        <a href="{{ route('admin.suppliers.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add Supplier</a>
    </x-page-header>
    <div class="card">
        <div class="border-b border-beige-100 p-4"><x-search-bar placeholder="Supplier name or phone…" /></div>
        @if($suppliers->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Supplier</th><th>Contact</th><th>GSTIN</th><th class="text-center">Items</th><th></th></tr></thead>
                <tbody>
                    @foreach($suppliers as $supplier)
                        <tr>
                            <td><p class="font-medium">{{ $supplier->name }}</p><p class="text-xs text-ink-400">{{ $supplier->contact_person }}</p></td>
                            <td><p>{{ $supplier->phone }}</p><p class="text-xs text-ink-400">{{ $supplier->email }}</p></td>
                            <td class="font-mono text-xs">{{ $supplier->gstin ?: '—' }}</td>
                            <td class="text-center">{{ $supplier->items_count }}</td>
                            <td class="text-right whitespace-nowrap"><a href="{{ route('admin.suppliers.edit', $supplier) }}" class="btn-icon"><x-icon name="pencil" /></a><x-delete-button :url="route('admin.suppliers.destroy', $supplier)" confirm="Items from this supplier will be kept." /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $suppliers->links() }}</div>
        @else
            <x-empty-state icon="truck" title="No suppliers yet"><a href="{{ route('admin.suppliers.create') }}" class="btn btn-primary">Add supplier</a></x-empty-state>
        @endif
    </div>
@endsection
