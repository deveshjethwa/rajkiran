{{-- Tailor's shears. The blades pivot on (0,0); --snip on any ancestor opens them. --}}
@php $sid = 'sc'.\Illuminate\Support\Str::random(6); @endphp
<svg viewBox="-70 -185 140 300" class="scissors-svg {{ $class ?? '' }}" aria-hidden="true">
    <defs>
        <linearGradient id="{{ $sid }}-steel" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#7f858e"/><stop offset=".45" stop-color="#f6f7f9"/><stop offset=".6" stop-color="#d9dde2"/><stop offset="1" stop-color="#6f757d"/></linearGradient>
        <linearGradient id="{{ $sid }}-grip" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#a83246"/><stop offset="1" stop-color="#5c1422"/></linearGradient>
        <radialGradient id="{{ $sid }}-gold"><stop offset="0" stop-color="#fbe7ac"/><stop offset="1" stop-color="#b88a36"/></radialGradient>
    </defs>
    <g class="blade-b">
        <g transform="scale(-1 1)">
            <path d="M-6 6 C-9 -40 -7 -112 1 -170 C8 -116 11 -44 8 6 Z" fill="url(#{{ $sid }}-steel)" stroke="#5f656d" stroke-width=".8"/>
            <path d="M2 8 C8 30 16 46 22 60" stroke="url(#{{ $sid }}-grip)" stroke-width="10" stroke-linecap="round" fill="none"/>
            <ellipse cx="30" cy="90" rx="21" ry="27" fill="none" stroke="url(#{{ $sid }}-grip)" stroke-width="10"/>
        </g>
    </g>
    <g class="blade-a">
        <path d="M-6 6 C-9 -40 -7 -112 1 -170 C8 -116 11 -44 8 6 Z" fill="url(#{{ $sid }}-steel)" stroke="#5f656d" stroke-width=".8"/>
        <path d="M1 -150 C4 -110 6 -50 5 0" stroke="#fff" stroke-opacity=".7" stroke-width="1.2" fill="none"/>
        <path d="M2 8 C8 30 16 46 22 60" stroke="url(#{{ $sid }}-grip)" stroke-width="10" stroke-linecap="round" fill="none"/>
        <ellipse cx="30" cy="90" rx="21" ry="27" fill="none" stroke="url(#{{ $sid }}-grip)" stroke-width="10"/>
    </g>
    <circle r="8" fill="url(#{{ $sid }}-gold)" stroke="#8a6a2a" stroke-width="1"/>
    <circle r="2.4" fill="#5b4520"/>
</svg>
