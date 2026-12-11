{{-- CSS 3D thread spool: 18 faces form the wound thread, two discs per flange. Fills an 84×120 box. --}}
<div class="spool-tilt" aria-hidden="true">
    <div class="spool3d">
        <span class="spool-cap" style="top:-36px"></span>
        <span class="spool-cap" style="top:-30px"></span>
        @for($k = 0; $k < 18; $k++)<span class="spool-face" style="--k: {{ $k }}"></span>@endfor
        <span class="spool-cap" style="top:64px"></span>
        <span class="spool-cap is-bottom" style="top:70px"></span>
    </div>
    <span class="spool-shade"></span>
</div>
