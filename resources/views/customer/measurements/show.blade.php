@extends('layouts.portal')
@section('title', $measurement->title)

@section('content')
    <x-page-header :title="$measurement->title" :subtitle="$measurement->garment_type.' · measured '.$measurement->measured_on->format('d M Y')" :back="route('customer.measurements.index')">
        <div class="flex rounded-full bg-white p-1 text-sm shadow-card">
            <a href="{{ request()->fullUrlWithQuery(['unit' => 'in']) }}" class="rounded-full px-3 py-1.5 {{ $unit === 'in' ? 'bg-blush-700 text-white' : '' }}">in</a>
            <a href="{{ request()->fullUrlWithQuery(['unit' => 'cm']) }}" class="rounded-full px-3 py-1.5 {{ $unit === 'cm' ? 'bg-blush-700 text-white' : '' }}">cm</a>
        </div>
    </x-page-header>
    <div class="card">
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Measurement</th><th class="text-right">Size ({{ $unit }})</th>@if($previous)<th class="text-right">Previous ({{ $previous->measured_on->format('d M Y') }})</th><th class="text-right">Change</th>@endif</tr></thead>
            <tbody>
                @foreach($comparison as $row)
                    <tr>
                        <td class="font-medium">{{ $row['label'] }}</td>
                        <td class="text-right font-display text-lg font-semibold">{{ $row['current'] ?? '—' }}</td>
                        @if($previous)
                            <td class="text-right text-ink-500">{{ $row['previous'] ?? '—' }}</td>
                            <td class="text-right">@if($row['difference'])<span class="{{ $row['difference'] > 0 ? 'text-amber-700' : 'text-sky-700' }}">{{ $row['difference'] > 0 ? '+' : '' }}{{ $row['difference'] }}</span>@else<span class="text-ink-300">—</span>@endif</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        @if($measurement->notes)<div class="border-t border-beige-100 p-5 text-sm"><p class="label">Notes</p>{!! nl2br(e($measurement->notes)) !!}</div>@endif
    </div>
    <p class="mt-4 text-xs text-ink-400">Need a change? Book a measurement visit and we'll save a new record. Your previous sizes are never overwritten.</p>
@endsection
