<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#8a3b47">
@if($settings->imageUrl('shop_favicon'))
    <link rel="icon" href="{{ $settings->imageUrl('shop_favicon') }}">
@else
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><circle cx='50' cy='50' r='48' fill='%238a3b47'/><text x='50' y='66' font-size='46' text-anchor='middle' fill='%23ecd8a4' font-family='Georgia'>RK</text></svg>">
@endif
@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
