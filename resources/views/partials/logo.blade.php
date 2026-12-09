@if($settings->imageUrl('shop_logo'))
    <img src="{{ $settings->imageUrl('shop_logo') }}" alt="{{ $settings->shopName() }}" class="h-11 w-auto">
@else
    <span class="flex items-center gap-3">
        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-br from-blush-700 to-blush-800 font-display text-lg font-semibold text-gold-200 ring-2 ring-gold-300/60 ring-offset-2 ring-offset-transparent">RK</span>
        <span class="leading-none">
            <span class="logo-name block font-display text-xl font-semibold {{ ($light ?? false) ? 'text-cream-100' : 'text-ink-900' }}">{{ \Illuminate\Support\Str::before($settings->shopName(), '&') ?: $settings->shopName() }}</span>
            <span class="logo-sub mt-0.5 block text-[10px] font-medium uppercase tracking-[0.32em] {{ ($light ?? false) ? 'text-gold-200' : 'text-gold-500' }}">{{ str_contains($settings->shopName(), '&') ? '& '.trim(\Illuminate\Support\Str::after($settings->shopName(), '&')) : 'Boutique' }}</span>
        </span>
    </span>
@endif
