@extends('pdf._layout', ['docTitle' => 'Report'])

@section('meta')
    <strong>{{ $report['title'] }}</strong><br>
    {{ $report['subtitle'] }}
@endsection

@section('body')
    @php $money = $report['money'] ?? []; @endphp
    @if(count($report['rows']))
        <table class="grid">
            <thead><tr>@foreach($report['columns'] as $key => $label)<th class="{{ in_array($key, $money) ? 'r' : '' }}">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach($report['rows'] as $row)
                    <tr>@foreach($report['columns'] as $key => $label)<td class="{{ in_array($key, $money) ? 'r' : '' }}">{{ in_array($key, $money) ? \App\Support\Money::format($row[$key] ?? 0) : ($row[$key] ?? '') }}</td>@endforeach</tr>
                @endforeach
                @if(! empty($report['totals']))
                    <tr>@foreach($report['columns'] as $key => $label)<td class="{{ in_array($key, $money) ? 'r' : '' }}"><strong>{{ isset($report['totals'][$key]) ? (in_array($key, $money) ? \App\Support\Money::format($report['totals'][$key]) : $report['totals'][$key]) : '' }}</strong></td>@endforeach</tr>
                @endif
            </tbody>
        </table>
    @else
        <p class="muted">No records for the selected period.</p>
    @endif
@endsection
