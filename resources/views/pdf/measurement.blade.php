@extends('pdf._layout', ['docTitle' => 'Measurement Sheet'])

@section('meta')
    <strong>{{ $measurement->garment_type }}</strong><br>
    Measured: {{ $measurement->measured_on->format('d M Y') }}<br>
    Unit: {{ $unit === 'cm' ? 'Centimetres' : 'Inches' }}
@endsection

@section('body')
    <div class="box" style="margin-bottom: 12px;">
        <strong style="font-size: 12px;">{{ $measurement->customer->name }}</strong> <span class="muted">({{ $measurement->customer->customer_code }})</span> · Ph {{ $measurement->customer->phone }}<br>
        <span class="small">{{ $measurement->title }}@if($measurement->takenBy) · Taken by {{ $measurement->takenBy->name }}@endif</span>
    </div>
    @php $values = array_values($measurement->values ?? []); $half = (int) ceil(count($values) / 2); @endphp
    <table><tr>
        @foreach([array_slice($values, 0, $half), array_slice($values, $half)] as $column)
            <td style="width: 50%; vertical-align: top; padding-right: 6px;">
                <table class="grid"><thead><tr><th>Measurement</th><th class="r">{{ $unit }}</th></tr></thead><tbody>
                    @foreach($column as $v)<tr><td>{{ $v['label'] }}</td><td class="r"><strong>{{ $measurement->valueIn($v['key'], $unit) ?? ($v['value'] ?? '—') }}</strong></td></tr>@endforeach
                </tbody></table>
            </td>
        @endforeach
    </tr></table>
    @if($measurement->notes)<div class="box" style="margin-top: 12px;"><strong>Notes:</strong> {!! nl2br(e($measurement->notes)) !!}</div>@endif
@endsection
