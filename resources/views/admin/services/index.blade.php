@extends('layouts.admin')
@section('title', 'Services')

@section('content')
    <x-page-header title="Services & Pricing" subtitle="Base prices are used as defaults on new orders.">
        <a href="{{ route('admin.services.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add Service</a>
    </x-page-header>
    <div class="card">
        <div class="border-b border-beige-100 p-4">
            <x-search-bar placeholder="Search services…">
                <select name="category" class="input w-auto"><option value="">All categories</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
            </x-search-bar>
        </div>
        @if($services->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Service</th><th>Category</th><th class="text-right">Base price</th><th class="text-center">Days</th><th class="text-center">Featured</th><th class="text-center">Active</th><th></th></tr></thead>
                <tbody>
                    @foreach($services as $service)
                        <tr>
                            <td><div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blush-50 text-blush-700"><x-icon :name="$service->icon ?: 'scissors'" /></span><div><p class="font-medium">{{ $service->name }}</p><p class="max-w-xs truncate text-xs text-ink-400">{{ $service->short_description }}</p></div></div></td>
                            <td>{{ $service->category?->name ?? '—' }}</td>
                            <td class="text-right">@money($service->base_price)</td>
                            <td class="text-center">{{ $service->estimated_days ?? '—' }}</td>
                            <td class="text-center"><x-toggle :url="route('admin.toggle', ['services', $service->id])" field="is_featured" :checked="$service->is_featured" /></td>
                            <td class="text-center"><x-toggle :url="route('admin.toggle', ['services', $service->id])" :checked="$service->is_active" /></td>
                            <td class="text-right whitespace-nowrap"><a href="{{ route('admin.services.edit', $service) }}" class="btn-icon"><x-icon name="pencil" /></a><x-delete-button :url="route('admin.services.destroy', $service)" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $services->links() }}</div>
        @else
            <x-empty-state icon="scissors" title="No services found"><a href="{{ route('admin.services.create') }}" class="btn btn-primary">Add service</a></x-empty-state>
        @endif
    </div>
@endsection
