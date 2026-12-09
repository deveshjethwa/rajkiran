<table class="grid" style="margin-bottom: 12px;">
    <thead><tr><th style="width: 4%">#</th><th>Garment</th><th class="c" style="width: 7%">Qty</th><th class="r">Stitching</th><th class="r">Material</th><th class="r">Extra</th><th class="r">Amount</th></tr></thead>
    <tbody>
        @foreach($order->items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td><strong>{{ $item->garment_name }}</strong>@if($item->category)<br><span class="muted small">{{ $item->category->name }}</span>@endif @if($item->fabric_details)<br><span class="muted small">Fabric: {{ $item->fabric_details }} {{ $item->fabric_color }}</span>@endif</td>
                <td class="c">{{ $item->quantity }}</td>
                <td class="r">{{ \App\Support\Money::format($item->stitching_charge) }}</td>
                <td class="r">{{ \App\Support\Money::format($item->material_charge) }}</td>
                <td class="r">{{ \App\Support\Money::format($item->extra_charge) }}</td>
                <td class="r">{{ \App\Support\Money::format($item->line_total) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
