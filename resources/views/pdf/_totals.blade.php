{{-- Expects $doc (order or invoice) and $grand (grand total) --}}
<table class="totals" style="width: 46%; margin-left: 54%;">
    <tr><td>Garments</td><td class="r">{{ \App\Support\Money::format($doc->items_total) }}</td></tr>
    @if($doc->additional_charges > 0)<tr><td>Additional charges</td><td class="r">{{ \App\Support\Money::format($doc->additional_charges) }}</td></tr>@endif
    @if($doc->discount_amount > 0)<tr><td>Discount</td><td class="r">- {{ \App\Support\Money::format($doc->discount_amount) }}</td></tr>@endif
    @if($doc->cgst_amount > 0 || $doc->igst_amount > 0)<tr><td>Taxable value</td><td class="r">{{ \App\Support\Money::format($doc->taxable_amount) }}</td></tr>@endif
    @if($doc->cgst_amount > 0)
        <tr><td>CGST @ {{ (float) $doc->cgst_rate }}%</td><td class="r">{{ \App\Support\Money::format($doc->cgst_amount) }}</td></tr>
        <tr><td>SGST @ {{ (float) $doc->sgst_rate }}%</td><td class="r">{{ \App\Support\Money::format($doc->sgst_amount) }}</td></tr>
    @endif
    @if($doc->igst_amount > 0)<tr><td>IGST @ {{ (float) $doc->igst_rate }}%</td><td class="r">{{ \App\Support\Money::format($doc->igst_amount) }}</td></tr>@endif
    <tr class="grand"><td>Total</td><td class="r">{{ \App\Support\Money::format($grand) }}</td></tr>
    <tr><td>Paid</td><td class="r">{{ \App\Support\Money::format($order->paid_amount) }}</td></tr>
    <tr><td><strong>Balance due</strong></td><td class="r"><strong>{{ \App\Support\Money::format($order->balance) }}</strong></td></tr>
</table>
<p class="small muted" style="margin-top: 6px;">Amount in words: <strong>{{ \App\Support\Money::inWords($grand) }}</strong></p>
