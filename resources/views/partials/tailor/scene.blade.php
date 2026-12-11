{{--
    3D tailoring still life for the home hero: a garment arch, a spinning thread spool,
    a needle stitching through cloth, a draped measuring tape and snipping shears.
    Every layer sits at its own depth (--z); experience.js tilts the rig with the pointer
    and spreads the layers apart as the hero scrolls away.
--}}
<div class="atelier-frame" aria-hidden="true">
    <div class="atelier" data-atelier>
        <div class="atelier-rig" data-atelier-rig>
            <div class="atelier-float">
                {{-- Back halo --}}
                <div class="atelier-layer" style="--z:-150; left:-10px; top:20px; width:420px; height:420px">
                    <svg class="halo-spin h-full w-full" viewBox="0 0 420 420">
                        <circle cx="210" cy="210" r="200" fill="none" stroke="#dfc07a" stroke-opacity=".45" stroke-width="1" stroke-dasharray="2 9"/>
                        <circle cx="210" cy="210" r="176" fill="none" stroke="#dfc07a" stroke-opacity=".25" stroke-width="1"/>
                    </svg>
                </div>

                {{-- Garment in a gilded arch --}}
                <div class="atelier-layer" style="--z:-60; left:70px; top:36px; width:260px; height:384px">
                    <div class="absolute -inset-3 rounded-t-full rounded-b-[2rem] border border-gold-300/50"></div>
                    <div class="h-full w-full overflow-hidden rounded-t-full rounded-b-[2rem] shadow-2xl ring-1 ring-gold-300/40">
                        <x-image :src="$image ?? null" alt="" :art="$art ?? 'bridal'" eager class="h-full w-full" />
                    </div>
                </div>

                {{-- Measuring tape draped over the arch --}}
                <svg class="atelier-layer" style="--z:-20; left:0; top:0; width:400px; height:500px" viewBox="0 0 400 500">
                    <path d="M44 300 C34 190 92 34 200 22 C308 34 366 190 356 250" stroke="#e7c35a" stroke-width="20" fill="none" stroke-linecap="round"/>
                    <path d="M44 300 C34 190 92 34 200 22 C308 34 366 190 356 250" stroke="#3b2a12" stroke-width="9" fill="none" stroke-dasharray="1.2 6.8" opacity=".7"/>
                    <path d="M44 300 C34 190 92 34 200 22 C308 34 366 190 356 250" stroke="#fff" stroke-opacity=".35" stroke-width="2" fill="none" transform="translate(0 -6)"/>
                    <path d="M34 296 l20 6 l-4 26 l-20 -6 z" fill="#c9a24a"/>
                </svg>

                {{--
                    Cloth, thread and needle share one plane with the spool so the thread lines up.
                    Each moving piece is its own layer, so the GPU moves it without repainting the SVG.
                --}}
                <div class="atelier-layer" style="--z:60; left:0; top:0; width:400px; height:500px">
                    <div class="cloth-wave absolute inset-0">
                        <svg class="h-full w-full" viewBox="0 0 400 500">
                            <defs>
                                <linearGradient id="cloth-fab" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f6c7cf"/><stop offset=".5" stop-color="#e48f9d"/><stop offset="1" stop-color="#b9566a"/></linearGradient>
                                <pattern id="cloth-buti" width="18" height="18" patternUnits="userSpaceOnUse"><circle cx="5" cy="5" r="1.5" fill="#fff6e0" opacity=".8"/><circle cx="14" cy="14" r="1" fill="#f3d48a"/></pattern>
                            </defs>
                            <path d="M212 378 C260 360 320 392 404 366 L420 470 C350 492 280 470 226 488 Z" fill="url(#cloth-fab)"/>
                            <path d="M212 378 C260 360 320 392 404 366 L420 470 C350 492 280 470 226 488 Z" fill="url(#cloth-buti)"/>
                            <path d="M226 488 C280 470 350 492 420 470" stroke="#dfc07a" stroke-width="7" fill="none"/>
                            <path d="M232 412 C280 396 330 424 396 404" stroke="#fff" stroke-opacity=".35" stroke-width="10" fill="none" stroke-linecap="round"/>
                            <path d="M236 446 C270 434 300 452 330 440" stroke="#7a1f2c" stroke-width="2.4" fill="none" stroke-dasharray="7 6" stroke-linecap="round"/>
                        </svg>
                    </div>
                    {{-- Thread from the spool down to the needle's eye --}}
                    <svg class="absolute inset-0 h-full w-full" viewBox="0 0 400 500">
                        <path d="M372 96 C430 170 300 250 352 362" stroke="#b01e2e" stroke-width="2" fill="none" stroke-linecap="round"/>
                    </svg>
                    <div class="needle-bob absolute inset-0">
                        <svg class="h-full w-full" viewBox="0 0 400 500">
                            <defs><linearGradient id="needle-steel" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#7f858e"/><stop offset=".5" stop-color="#fbfcfd"/><stop offset="1" stop-color="#6f757d"/></linearGradient></defs>
                            <path d="M352 362 C350 380 346 404 340 430" stroke="#b01e2e" stroke-width="2" fill="none"/>
                            <path d="M357 352 L333 448 L330 447 L349 351 Z" fill="url(#needle-steel)" stroke="#5f656d" stroke-width=".6"/>
                            <ellipse cx="352" cy="360" rx="1.6" ry="5" transform="rotate(14 352 360)" fill="#2a1f1d"/>
                        </svg>
                    </div>
                </div>

                {{-- CSS 3D thread spool --}}
                <div class="atelier-layer" style="--z:60; left:300px; top:8px; width:84px; height:120px">
                    @include('partials.tailor.spool')
                </div>

                {{-- Shears in the foreground --}}
                <div class="atelier-layer" data-snip style="--z:130; left:-46px; top:300px; width:150px; height:220px">
                    <div class="h-full w-full" style="transform: rotate(-62deg)">@include('partials.tailor.scissors', ['class' => 'h-full w-full drop-shadow-2xl'])</div>
                </div>

                {{-- Floating notes --}}
                <div class="atelier-layer hidden sm:block" style="--z:100; left:-74px; top:96px">
                    <div class="rounded-2xl border border-gold-300/50 bg-white/90 px-4 py-3 text-sm text-ink-900 shadow-xl">
                        <p class="flex items-center gap-2 font-medium"><x-icon name="ruler" class="h-4 w-4 text-blush-700" /> Perfect fit</p>
                        <p class="text-xs text-ink-500">Measurements saved for life</p>
                    </div>
                </div>
                <div class="atelier-layer" style="--z:40; left:-6px; top:-18px; width:104px; height:104px">
                    <div class="relative flex h-full w-full items-center justify-center rounded-full bg-cream-50 text-blush-800 shadow-2xl">
                        <svg viewBox="0 0 100 100" class="spin-slow absolute inset-0 h-full w-full">
                            <defs><path id="seal-path" d="M50,50 m-38,0 a38,38 0 1,1 76,0 a38,38 0 1,1 -76,0" /></defs>
                            <text font-size="9.5" letter-spacing="3.2" fill="currentColor"><textPath href="#seal-path">MADE TO MEASURE · HANDCRAFTED · </textPath></text>
                        </svg>
                        <x-icon name="scissors" class="h-6 w-6 text-gold-500" />
                    </div>
                </div>

                {{-- Gold dust at different depths --}}
                @foreach([[30, 40, 160], [360, 200, 90], [120, 460, 150], [390, 330, -40], [16, 230, -90], [210, -10, 30]] as [$x, $y, $z])
                    <span class="atelier-layer atelier-dust" style="--z:{{ $z }}; left:{{ $x }}px; top:{{ $y }}px; --d: {{ $loop->index }}"></span>
                @endforeach
            </div>
        </div>
    </div>
</div>
