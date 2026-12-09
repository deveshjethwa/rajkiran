@extends('layouts.portal')
@section('title', 'My Measurements')

@section('content')
    <x-page-header title="My Measurements" subtitle="Every measurement taken at the boutique is kept as a separate record." />
    @forelse($groups as $garment => $records)
        <div class="card mb-6">
            <div class="card-header"><h2 class="card-title">{{ $garment }}</h2><span class="text-xs text-ink-400">{{ $records->count() }} {{ Str::plural('record', $records->count()) }}</span></div>
            @foreach($records as $m)
                <a href="{{ route('customer.measurements.show', $m) }}" class="flex items-center justify-between border-b border-beige-100 px-5 py-3 last:border-0 hover:bg-cream-50">
                    <span><span class="block font-medium">{{ $m->title }}</span><span class="text-xs text-ink-400">Measured {{ $m->measured_on->format('d M Y') }}</span></span>
                    @if($loop->first)<x-badge color="emerald">Latest</x-badge>@else<x-icon name="chevron-right" class="h-4 w-4 text-ink-300" />@endif
                </a>
            @endforeach
        </div>
    @empty
        <div class="card"><x-empty-state icon="ruler" title="No measurements yet" message="Book a measurement visit and your sizes will be saved here." /></div>
    @endforelse
@endsection
