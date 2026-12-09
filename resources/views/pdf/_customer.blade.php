<div class="box" style="margin-bottom: 12px;">
    <span class="muted small">BILL TO</span><br>
    <strong style="font-size: 12px;">{{ $customer->name }}</strong> <span class="muted">({{ $customer->customer_code }})</span><br>
    Ph: {{ $customer->phone }} @if($customer->email) · {{ $customer->email }}@endif
    @if($customer->address)<br>{{ $customer->address }}{{ $customer->city ? ', '.$customer->city : '' }} {{ $customer->pincode }}@endif
</div>
