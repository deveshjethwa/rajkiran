{{-- Fabric swatch book that fans open in 3D as it scrolls into view. --}}
@php
    $fabrics = [
        ['silk', 'Banarasi Silk'],
        ['velvet', 'Velvet'],
        ['georgette', 'Georgette'],
        ['organza', 'Organza'],
        ['brocade', 'Brocade'],
        ['cotton', 'Block-print Cotton'],
        ['net', 'Net'],
        ['chiffon', 'Chiffon'],
    ];
@endphp
<section class="relative overflow-hidden bg-cream-50 py-16 sm:py-28" data-swatches>
    <div class="paisley-bg absolute inset-0 opacity-50"></div>
    <div class="relative mx-auto grid max-w-7xl items-center gap-8 px-5 sm:gap-16 sm:px-6 lg:grid-cols-[0.9fr_1.1fr]">
        <div data-reveal="left">
            <p class="eyebrow">Fabric wisdom</p>
            <h2 class="section-title mt-4">Every fabric, <em class="text-blush-700">mastered</em></h2>
            <p class="mt-6 text-lg leading-relaxed text-ink-500">From airy organza to heavy brocade and velvet, every fabric falls, stretches and drapes differently. We cut and stitch each one the way it deserves, so your outfit sits beautifully.</p>
            <ul class="mt-8 grid grid-cols-2 gap-3 text-sm text-ink-700">
                <li class="flex items-center gap-2"><x-icon name="scissors" class="h-4 w-4 text-gold-500" /> Pattern cut to your body</li>
                <li class="flex items-center gap-2"><x-icon name="ruler" class="h-4 w-4 text-gold-500" /> Fabric-aware allowances</li>
                <li class="flex items-center gap-2"><x-icon name="sparkles" class="h-4 w-4 text-gold-500" /> Neat inner finishing</li>
                <li class="flex items-center gap-2"><x-icon name="heart" class="h-4 w-4 text-gold-500" /> Bring your own fabric</li>
            </ul>
            <a href="{{ route('appointments.create') }}" class="btn btn-dark mt-10" data-magnetic>Bring your fabric in <x-icon name="arrow-right" /></a>
        </div>
        <div class="swatch-stage" data-reveal="zoom">
            <div class="swatch-fan" data-swatch-fan style="--n: {{ count($fabrics) }}">
                @foreach($fabrics as $i => [$texture, $name])
                    <div class="swatch swatch-{{ $texture }}" style="--k: {{ $i }}" tabindex="0">
                        <span class="swatch-label">{{ $name }}</span>
                        <span class="swatch-pinked"></span>
                    </div>
                @endforeach
                <span class="swatch-rivet"></span>
            </div>
            <p class="mt-2 text-center text-xs uppercase tracking-[0.3em] text-ink-400"><span class="sm:hidden">Tap a swatch</span><span class="hidden sm:inline">Hover a swatch</span></p>
        </div>
    </div>
</section>
