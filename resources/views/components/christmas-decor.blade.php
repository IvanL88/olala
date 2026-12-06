<div class="christmas-lights" aria-hidden="true">
    @for ($light = 0; $light < 14; $light++)
        <span style="animation-delay: {{ $light * 0.12 }}s"></span>
    @endfor
</div>
