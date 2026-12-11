{{-- Thumb-reach action bar on phones: the boutique's main calls to action, always one tap away. --}}
@php
    $dock = array_values(array_filter([
        ['label' => 'Designs', 'icon' => 'sparkles', 'href' => route('gallery.index'), 'active' => request()->routeIs('gallery.*')],
        $settings->whatsappNumber() ? ['label' => 'WhatsApp', 'icon' => 'message-circle', 'href' => \App\Support\WhatsAppLink::shop('Hello '.$settings->shopName().', I would like to know more about your tailoring services.'), 'external' => true] : null,
        ['label' => 'Book', 'icon' => 'calendar-check', 'href' => route('appointments.create'), 'primary' => true, 'active' => request()->routeIs('appointments.*')],
        $settings->get('shop_phone') ? ['label' => 'Call', 'icon' => 'phone', 'href' => 'tel:'.$settings->get('shop_phone')] : null,
        $settings->get('shop_map_directions') ? ['label' => 'Directions', 'icon' => 'map-pin', 'href' => $settings->get('shop_map_directions'), 'external' => true] : null,
        ['label' => 'Contact', 'icon' => 'mail', 'href' => route('contact'), 'active' => request()->routeIs('contact')],
    ]));
    $dock = array_slice($dock, 0, 5);
@endphp
<nav class="mobile-dock md:hidden" aria-label="Quick actions">
    <div class="grid" style="grid-template-columns: repeat({{ count($dock) }}, minmax(0, 1fr))">
        @foreach($dock as $item)
            <a href="{{ $item['href'] }}" @if($item['external'] ?? false) target="_blank" rel="noopener" @endif
               @class(['dock-item', 'is-primary' => $item['primary'] ?? false, 'is-active' => $item['active'] ?? false])>
                <span class="dock-icon"><x-icon :name="$item['icon']" class="h-5 w-5" /></span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
