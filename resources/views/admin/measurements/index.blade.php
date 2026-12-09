@extends('layouts.admin')
@section('title', 'Measurements')

@section('content')
    <x-page-header title="Measurements" subtitle="Every measurement is saved as history — nothing is ever overwritten." />
    <div class="card">
        <div class="border-b border-beige-100 p-4">
            <x-search-bar placeholder="Search by customer name, phone or ID…">
                <select name="garment" class="input w-auto"><option value="">All garments</option>@foreach($garments as $g)<option value="{{ $g }}" @selected(request('garment') === $g)>{{ $g }}</option>@endforeach</select>
            </x-search-bar>
        </div>
        @if($measurements->isNotEmpty())
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Customer</th><th>Measurement</th><th>Garment</th><th>Date</th><th>Unit</th><th>Taken by</th><th></th></tr></thead>
                <tbody>
                    @foreach($measurements as $m)
                        <tr>
                            <td><a href="{{ route('admin.customers.show', $m->customer) }}#measurements" class="font-medium hover:text-blush-700">{{ $m->customer?->name }}</a><p class="text-xs text-ink-400">{{ $m->customer?->customer_code }}</p></td>
                            <td>{{ $m->title }}</td>
                            <td><x-badge color="blush">{{ $m->garment_type }}</x-badge></td>
                            <td>{{ $m->measured_on->format('d M Y') }}</td>
                            <td>{{ $m->unit === 'cm' ? 'cm' : 'inch' }}</td>
                            <td class="text-ink-500">{{ $m->takenBy?->name ?? '—' }}</td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('admin.measurements.show', $m) }}" class="btn-icon"><x-icon name="eye" /></a>
                                <a href="{{ route('admin.measurements.pdf', $m) }}" target="_blank" class="btn-icon"><x-icon name="printer" /></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="border-t border-beige-100 p-4">{{ $measurements->links() }}</div>
        @else
            <x-empty-state icon="ruler" title="No measurements found" message="Open a customer profile to take measurements." >
                <a href="{{ route('admin.customers.index') }}" class="btn btn-primary">Go to customers</a>
            </x-empty-state>
        @endif
    </div>
@endsection
