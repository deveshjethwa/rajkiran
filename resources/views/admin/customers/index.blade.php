@extends('layouts.admin')
@section('title', 'Customers')

@section('content')
    <x-page-header title="Customers" :subtitle="number_format($customers->total()).' customers'">
        <a href="{{ route('admin.customers.create') }}" class="btn btn-primary"><x-icon name="user-plus" /> Add Customer</a>
    </x-page-header>

    <div class="card">
        <div class="border-b border-beige-100 p-4"><x-search-bar placeholder="Search name, phone, email or customer ID…" /></div>
        @php
            $sortLink = fn ($key, $label) => '<a href="'.e(request()->fullUrlWithQuery(['sort' => $key, 'dir' => $sort === $key && $dir === 'asc' ? 'desc' : 'asc'])).'" class="inline-flex items-center gap-1 hover:text-blush-700">'.e($label).($sort === $key ? ($dir === 'asc' ? ' ↑' : ' ↓') : '').'</a>';
        @endphp
        @if($customers->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead><tr>
                        <th>{!! $sortLink('code', 'ID') !!}</th>
                        <th>{!! $sortLink('name', 'Customer') !!}</th>
                        <th>Contact</th>
                        <th>City</th>
                        <th class="text-center">{!! $sortLink('orders', 'Orders') !!}</th>
                        <th class="text-right">{!! $sortLink('balance', 'Outstanding') !!}</th>
                        <th>{!! $sortLink('created', 'Since') !!}</th>
                        <th></th>
                    </tr></thead>
                    <tbody>
                        @foreach($customers as $customer)
                            <tr>
                                <td class="font-mono text-xs text-ink-500">{{ $customer->customer_code }}</td>
                                <td>
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blush-100 to-gold-100 text-sm font-medium text-blush-700">{{ mb_substr($customer->name, 0, 1) }}</span>
                                        <span><span class="block font-medium text-ink-900 hover:text-blush-700">{{ $customer->name }}</span>@unless($customer->is_active)<x-badge color="stone">Inactive</x-badge>@endunless @if($customer->user_id)<span class="text-[11px] text-emerald-600">● Portal</span>@endif</span>
                                    </a>
                                </td>
                                <td><p>{{ $customer->phone }}</p><p class="text-xs text-ink-400">{{ $customer->email }}</p></td>
                                <td class="text-ink-500">{{ $customer->city ?: '—' }}</td>
                                <td class="text-center">{{ $customer->orders_count }}</td>
                                <td class="text-right {{ $customer->outstanding > 0 ? 'font-medium text-rose-600' : 'text-ink-400' }}">@money($customer->outstanding ?? 0)</td>
                                <td class="text-xs text-ink-500">{{ $customer->created_at->format('d M Y') }}</td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ \App\Support\WhatsAppLink::make($customer->whatsappNumber()) }}" target="_blank" rel="noopener" class="btn-icon hover:text-emerald-600" title="WhatsApp"><x-icon name="message-circle" /></a>
                                    <a href="{{ route('admin.customers.edit', $customer) }}" class="btn-icon" title="Edit"><x-icon name="pencil" /></a>
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="btn-icon" title="View"><x-icon name="eye" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-beige-100 p-4">{{ $customers->links() }}</div>
        @else
            <x-empty-state icon="users" title="No customers found" :message="request('q') ? 'Try a different search.' : 'Add your first customer to start taking orders.'">
                <a href="{{ route('admin.customers.create') }}" class="btn btn-primary"><x-icon name="user-plus" /> Add Customer</a>
            </x-empty-state>
        @endif
    </div>
@endsection
