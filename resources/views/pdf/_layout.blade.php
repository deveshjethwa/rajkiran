<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $docTitle }}</title>
    <style>
        @page { margin: 28px 34px; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 10.5px; color: #2b2326; margin: 0; }
        h1, h2, h3 { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: top; }
        .brand { font-size: 20px; font-weight: bold; color: #7a2e3b; }
        .muted { color: #7b6f72; }
        .small { font-size: 9px; }
        .doc-title { font-size: 16px; font-weight: bold; letter-spacing: 2px; color: #7a2e3b; text-transform: uppercase; }
        .rule { border-top: 2px solid #c9a24a; margin: 10px 0 14px; }
        .box { border: 1px solid #eadfd5; border-radius: 6px; padding: 8px 10px; }
        .grid th { background: #7a2e3b; color: #fff; text-align: left; padding: 6px 7px; font-size: 9.5px; }
        .grid td { border-bottom: 1px solid #eadfd5; padding: 6px 7px; vertical-align: top; }
        .grid tr:nth-child(even) td { background: #fbf7f2; }
        .r { text-align: right; }
        .c { text-align: center; }
        .totals td { padding: 4px 7px; }
        .totals .grand td { font-size: 13px; font-weight: bold; border-top: 1.5px solid #2b2326; padding-top: 7px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; background: #f6e6e8; color: #7a2e3b; font-size: 9px; }
        .footer { position: fixed; bottom: -10px; left: 0; right: 0; text-align: center; font-size: 8.5px; color: #9a8f92; }
    </style>
</head>
<body>
    @php $logo = $settings->get('shop_logo') ? \Illuminate\Support\Facades\Storage::disk('public')->path($settings->get('shop_logo')) : null; @endphp
    <table class="head">
        <tr>
            <td style="width: 60%">
                @if($logo && is_file($logo) && ! str_ends_with($logo, '.svg'))<img src="{{ $logo }}" style="max-height: 46px; margin-bottom: 4px;"><br>@endif
                <span class="brand">{{ $settings->shopName() }}</span><br>
                @if($settings->get('shop_tagline'))<span class="muted small">{{ $settings->get('shop_tagline') }}</span><br>@endif
                <span class="small">{{ $settings->fullAddress() }}</span><br>
                <span class="small">@if($settings->get('shop_phone'))Ph: {{ $settings->get('shop_phone') }}@endif @if($settings->get('shop_email')) · {{ $settings->get('shop_email') }}@endif</span>
                @if($settings->bool('gst_enabled') && $settings->get('gstin'))<br><span class="small"><strong>GSTIN:</strong> {{ $settings->get('gstin') }}</span>@endif
            </td>
            <td class="r">
                <span class="doc-title">{{ $docTitle }}</span><br>
                @yield('meta')
            </td>
        </tr>
    </table>
    <div class="rule"></div>
    @yield('body')
    <div class="footer">{{ $settings->get('invoice_footer') ?: $settings->shopName() }} · Generated {{ now()->format('d M Y, g:i A') }}</div>
</body>
</html>
