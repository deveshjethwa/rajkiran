@extends('layouts.admin')
@section('title', 'Offers')

@section('content')
    <x-page-header title="Special Offers" subtitle="Active offers within their dates are shown on the homepage.">
        <a href="{{ route('admin.offers.create') }}" class="btn btn-primary"><x-icon name="plus" /> Add Offer</a>
    </x-page-header>
    <div class="card">
        @if($offers->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Offer</th><th>Valid</th><th>Status</th><th class="text-center">Active</th><th></th></tr></thead>
                <tbody>
                    @foreach($offers as $offer)
                        @php $live = $offer->is_active && (! $offer->valid_from || $offer->valid_from->lte(today())) && (! $offer->valid_until || $offer->valid_until->gte(today())); @endphp
                        <tr>
                            <td><p class="font-medium">{{ $offer->title }} @if($offer->badge)<x-badge color="gold">{{ $offer->badge }}</x-badge>@endif</p><p class="max-w-md truncate text-xs text-ink-400">{{ $offer->description }}</p></td>
                            <td class="text-sm">{{ $offer->valid_from?->format('d M Y') ?? 'Now' }} – {{ $offer->valid_until?->format('d M Y') ?? 'No end' }}</td>
                            <td>@if($live)<x-badge color="emerald">Live</x-badge>@elseif($offer->valid_until && $offer->valid_until->lt(today()))<x-badge color="stone">Expired</x-badge>@else<x-badge color="amber">Not live</x-badge>@endif</td>
                            <td class="text-center"><x-toggle :url="route('admin.toggle', ['offers', $offer->id])" :checked="$offer->is_active" /></td>
                            <td class="text-right whitespace-nowrap"><a href="{{ route('admin.offers.edit', $offer) }}" class="btn-icon"><x-icon name="pencil" /></a><x-delete-button :url="route('admin.offers.destroy', $offer)" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $offers->links() }}</div>
        @else
            <x-empty-state icon="gift" title="No offers"><a href="{{ route('admin.offers.create') }}" class="btn btn-primary">Create an offer</a></x-empty-state>
        @endif
    </div>
@endsection
