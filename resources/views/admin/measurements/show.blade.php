@extends('layouts.admin')
@section('title', $measurement->title)

@section('content')
    <x-page-header :title="$measurement->title" :subtitle="$measurement->customer->name.' · '.$measurement->customer->customer_code.' · measured '.$measurement->measured_on->format('d M Y')" :back="route('admin.customers.show', $measurement->customer).'#measurements'">
        <div class="flex rounded-full bg-white p-1 text-sm shadow-card">
            <a href="{{ request()->fullUrlWithQuery(['unit' => 'in']) }}" class="rounded-full px-3 py-1.5 {{ $unit === 'in' ? 'bg-blush-700 text-white' : '' }}">in</a>
            <a href="{{ request()->fullUrlWithQuery(['unit' => 'cm']) }}" class="rounded-full px-3 py-1.5 {{ $unit === 'cm' ? 'bg-blush-700 text-white' : '' }}">cm</a>
        </div>
        <a href="{{ route('admin.measurements.pdf', [$measurement, 'unit' => $unit]) }}" target="_blank" class="btn btn-outline"><x-icon name="printer" /> Print</a>
        <a href="{{ route('admin.measurements.pdf', [$measurement, 'unit' => $unit, 'download' => 1]) }}" class="btn btn-outline"><x-icon name="download" /> PDF</a>
        <a href="{{ route('admin.measurements.create', [$measurement->customer, 'from' => $measurement->id]) }}" class="btn btn-primary"><x-icon name="copy" /> New version</a>
    </x-page-header>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="card-header">
                <h2 class="card-title">{{ $measurement->garment_type }} @if($compareWith)<span class="text-base font-normal text-ink-400">compared with {{ $compareWith->measured_on->format('d M Y') }}</span>@endif</h2>
                @if($history->count() > 1)
                    <form method="GET" class="flex items-center gap-2"><input type="hidden" name="unit" value="{{ $unit }}">
                        <select name="compare" class="input py-1.5 text-xs" onchange="this.form.submit()">
                            <option value="">Compare with…</option>
                            @foreach($history->where('id', '!=', $measurement->id) as $h)<option value="{{ $h->id }}" @selected($compareWith?->id === $h->id)>{{ $h->title }} ({{ $h->measured_on->format('d M Y') }})</option>@endforeach
                        </select>
                    </form>
                @endif
            </div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Measurement</th><th class="text-right">Current ({{ $unit }})</th>@if($compareWith)<th class="text-right">Previous</th><th class="text-right">Change</th>@endif</tr></thead>
                <tbody>
                    @foreach($comparison as $row)
                        <tr>
                            <td class="font-medium">{{ $row['label'] }}</td>
                            <td class="text-right font-display text-lg font-semibold">{{ $row['current'] ?? '—' }}</td>
                            @if($compareWith)
                                <td class="text-right text-ink-500">{{ $row['previous'] ?? '—' }}</td>
                                <td class="text-right">
                                    @if($row['difference'] !== null && $row['difference'] != 0)
                                        <span class="{{ $row['difference'] > 0 ? 'text-amber-700' : 'text-sky-700' }}">{{ $row['difference'] > 0 ? '+' : '' }}{{ $row['difference'] }}</span>
                                    @elseif($row['difference'] === 0.0)<span class="text-ink-400">=</span>@else<span class="text-ink-300">—</span>@endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            @if($measurement->notes)<div class="border-t border-beige-100 p-5"><p class="label">Notes</p><p class="text-sm">{!! nl2br(e($measurement->notes)) !!}</p></div>@endif
        </div>

        <div class="space-y-6">
            <div class="card p-5 text-sm">
                <dl class="space-y-2">
                    <div class="flex justify-between"><dt class="text-ink-400">Recorded unit</dt><dd>{{ $measurement->unit === 'cm' ? 'Centimetres' : 'Inches' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-400">Taken by</dt><dd>{{ $measurement->takenBy?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-400">Saved</dt><dd>{{ $measurement->created_at->format('d M Y, g:i A') }}</dd></div>
                    @if($measurement->previous)<div class="flex justify-between"><dt class="text-ink-400">Revision of</dt><dd><a href="{{ route('admin.measurements.show', $measurement->previous) }}" class="text-blush-700 hover:underline">{{ $measurement->previous->title }}</a></dd></div>@endif
                </dl>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ $measurement->garment_type }} history</h2></div>
                @foreach($history as $h)
                    <a href="{{ route('admin.measurements.show', [$h, 'unit' => $unit]) }}" class="flex items-center justify-between border-b border-beige-100 px-5 py-3 last:border-0 {{ $h->id === $measurement->id ? 'bg-blush-50' : 'hover:bg-cream-50' }}">
                        <span><span class="block text-sm font-medium">{{ $h->title }}</span><span class="text-xs text-ink-400">{{ $h->measured_on->format('d M Y') }}</span></span>
                        @if($loop->first)<x-badge color="emerald">Latest</x-badge>@endif
                    </a>
                @endforeach
            </div>
            @can('delete', $measurement)
                <x-delete-button :url="route('admin.measurements.destroy', $measurement)" label="Delete this record" confirm="Delete this measurement record permanently?" />
            @endcan
        </div>
    </div>
@endsection
