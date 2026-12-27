@extends('layouts.store')

@section('title', $product->name)

@section('content')
@php
    $images = $product->images;
            $canBuy = $product->has_variants
                ? $variants->contains(fn ($variant) => ($variant->stockItem?->available() ?? 0) > 0)
                : (($product->defaultStockItem?->available() ?? 0) > 0);
    $wa = preg_replace('/\D+/', '', (string) \App\Models\Setting::get('whatsapp_number', '5492915551234'));
    $waText = rawurlencode('Hola, quiero consultar por '.$product->name);
    $sizeValue = fn ($variant) => $variant->attributeValues->first(fn ($v) => $v->attribute?->slug === 'talle')?->value;
    $extraValue = fn ($variant) => $variant->attributeValues
        ->filter(fn ($v) => $v->attribute?->slug !== 'talle')
        ->map->value
        ->join(' / ');
    $variantExtras = $variants->map($extraValue)->filter(fn ($v) => $v !== '')->unique()->values();
    $fixedVariantExtra = $variantExtras->count() === 1 ? $variantExtras->first() : null;
    $sizeCounts = $variants->groupBy($sizeValue)->map->count();
@endphp
<div class="pdp">
    <div class="pdp-gallery">
        @if($images->isNotEmpty())
            <img id="product-hero" src="{{ $images->first()->url() }}" alt="{{ $product->name }}">
            @if($images->count() > 1)
                <div class="pdp-thumbs">
                    @foreach($images as $image)
                        <button type="button" class="pdp-thumb" data-image="{{ $image->url() }}">
                            <img src="{{ $image->url() }}" alt="">
                        </button>
                    @endforeach
                </div>
            @endif
        @else
            <img id="product-hero" src="{{ asset('images/brand/logo-header.png') }}" alt="{{ $product->name }}">
        @endif
    </div>
    <div class="pdp-info">
        <p class="product-tile-cat">{{ $product->category->name }}</p>
        <h1>{{ $product->name }}</h1>
        @if($product->short_description)
            <p class="pdp-lead">{{ $product->short_description }}</p>
        @endif
        @if($product->has_variants && $fixedVariantExtra)
            <p class="pdp-variant-fixed">{{ $fixedVariantExtra }}</p>
        @endif

        <div class="pdp-prices">
            <p class="product-tile-price">{{ \App\Support\Money::ar($prices['transfer']) }} <span>Efectivo/Transferencia −10%</span></p>
            <p>Precio con tarjeta {{ \App\Support\Money::ar($prices['list']) }}</p>
            <p class="product-tile-installments">3 cuotas sin interés de {{ \App\Support\Money::ar(round($prices['list'] / 3, 2)) }}</p>
        </div>

        @if($product->description)
            <p class="pdp-copy">{!! nl2br(e($product->description)) !!}</p>
        @endif

        @if($product->size_chart_image || $product->size_chart)
            <section class="pdp-size-guide" id="product-size-guide" aria-labelledby="product-size-guide-title">
                <div class="pdp-size-guide-heading">
                    <h2 id="product-size-guide-title">Guía de talles</h2>
                    @if($product->size_chart_image)
                        <a href="{{ $product->sizeChartImageUrl() }}" target="_blank" rel="noopener" class="pdp-size-guide-open">Ampliar imagen</a>
                    @endif
                </div>
                @if($product->size_chart_image)
                    <a href="{{ $product->sizeChartImageUrl() }}" target="_blank" rel="noopener" class="pdp-size-guide-open pdp-size-guide-image" aria-label="Ampliar guía de talles de {{ $product->name }}">
                        <img src="{{ $product->sizeChartImageUrl() }}" alt="Guía de talles de {{ $product->name }}" loading="lazy">
                    </a>
                @endif
                @if($product->size_chart)
                    <p class="pdp-size-guide-text">{!! nl2br(e($product->size_chart)) !!}</p>
                @endif
            </section>
        @endif

        <form method="post" action="{{ route('cart.add') }}" class="pdp-buy">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            @if($product->has_variants)
                <div class="pdp-label-row">
                    <label for="variant-select">Talle</label>
                </div>
                <select name="variant_id" id="variant-select" required @disabled(! $canBuy)>
                    <option value="">Elegí talle</option>
                    @foreach($variants as $variant)
                        @php
                            $avail = $variant->stockItem?->available() ?? 0;
                            $size = $sizeValue($variant);
                            $optionLabel = $size ?: $variant->label();
                            if ($size && ($sizeCounts[$size] ?? 0) > 1) {
                                $extra = $extraValue($variant);
                                if ($extra !== '') {
                                    $optionLabel .= ' · '.$extra;
                                }
                            }
                        @endphp
                        <option value="{{ $variant->id }}" @disabled($avail < 1) @if($variant->images->first()) data-image="{{ $variant->images->first()->url() }}" @endif>
                            {{ $optionLabel }} @if($avail < 1) (sin stock) @else ({{ $avail }} disp.) @endif
                        </option>
                    @endforeach
                </select>
            @else
                @php $avail = $product->defaultStockItem?->available() ?? 0 @endphp
                <p class="mb-2">Disponibles: {{ $avail }}</p>
            @endif
            @if(! $canBuy)
                <p class="pdp-stock">Sin stock</p>
            @endif
            <div class="product-buy">
                <label>
                    Cantidad
                    <input type="number" name="quantity" value="1" min="1" @disabled(! $canBuy)>
                </label>
                <button type="submit" class="btn-buy product-buy-btn" @disabled(! $canBuy)>Agregar al carrito</button>
            </div>
        </form>

        <div class="pdp-ship" id="product-ship" data-url="{{ route('product.quote', $product->slug) }}">
            <h2>Envío</h2>
            <div class="pdp-ship-row">
                <input id="product-postal" inputmode="numeric" maxlength="4" value="8000" aria-label="Código postal">
                <button type="button" id="product-ship-btn">Calcular</button>
            </div>
            <p id="product-ship-result">Envío a coordinar.</p>
        </div>

        <a class="pdp-wa" href="https://wa.me/{{ $wa }}?text={{ $waText }}">Consultar por WhatsApp</a>

        <div class="pdp-notes">
            @if($product->material)<p><strong>Material:</strong> {!! nl2br(e($product->material)) !!}</p>@endif
            @if($product->care_instructions)<p><strong>Cuidado:</strong> {!! nl2br(e($product->care_instructions)) !!}</p>@endif
            @if($product->season)<p><strong>Temporada:</strong> {{ $product->season }}</p>@endif
            @if($product->buyer_notes)<p>{{ $product->buyer_notes }}</p>@endif
        </div>
    </div>
</div>

@if($product->size_chart_image)
    <dialog class="pdp-size-dialog" id="size-guide-dialog" aria-label="Guía de talles de {{ $product->name }}">
            <div class="pdp-size-dialog-toolbar">
                <strong>Guía de talles</strong>
                <div>
                    <button type="button" id="size-guide-zoom" aria-pressed="false">Acercar</button>
                    <button type="button" id="size-guide-close">Cerrar</button>
                </div>
            </div>
            <div class="pdp-size-dialog-content" id="size-guide-content">
                <img src="{{ $product->sizeChartImageUrl() }}" alt="Guía de talles de {{ $product->name }}" loading="lazy">
            </div>
        </dialog>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const hero = document.getElementById('product-hero');
    const sizeDialog = document.getElementById('size-guide-dialog');
    if (sizeDialog && typeof sizeDialog.showModal === 'function') {
        const zoom = document.getElementById('size-guide-zoom');
        const content = document.getElementById('size-guide-content');
        const image = content.querySelector('img');
        let opener = null;

        const setZoom = (zoomed) => {
            sizeDialog.classList.toggle('is-zoomed', zoomed);
            zoom.textContent = zoomed ? 'Ver completa' : 'Acercar';
            zoom.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
            if (zoomed) {
                const width = content.clientWidth * (content.clientWidth < 700 ? 2.5 : 2);
                image.style.width = width + 'px';
            } else {
                image.style.width = '';
            }
            content.scrollTop = 0;
            content.scrollLeft = 0;
        };

        document.querySelectorAll('.pdp-size-guide-open').forEach((link) => {
            link.addEventListener('click', (event) => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                opener = link;
                sizeDialog.showModal();
                setZoom(false);
            });
        });
        zoom.addEventListener('click', () => setZoom(!sizeDialog.classList.contains('is-zoomed')));
        document.getElementById('size-guide-close').addEventListener('click', () => sizeDialog.close());
        sizeDialog.addEventListener('click', (event) => {
            if (event.target === sizeDialog) sizeDialog.close();
        });
        sizeDialog.addEventListener('close', () => opener?.focus());
    }

    document.querySelectorAll('.pdp-thumb').forEach((button) => {
        button.addEventListener('click', () => {
            if (hero && button.dataset.image) hero.src = button.dataset.image;
        });
    });
    document.getElementById('variant-select')?.addEventListener('change', (event) => {
        const image = event.target.selectedOptions[0]?.dataset.image;
        if (image && hero) hero.src = image;
    });

    const box = document.getElementById('product-ship');
    const input = document.getElementById('product-postal');
    const result = document.getElementById('product-ship-result');
    document.getElementById('product-ship-btn')?.addEventListener('click', async () => {
        const body = { shipping_postal_code: input.value };
        const variant = document.getElementById('variant-select');
        const quantity = document.querySelector('.pdp-buy input[name="quantity"]');
        if (variant?.value) body.variant_id = variant.value;
        if (quantity?.value) body.quantity = quantity.value;
        const response = await fetch(box.dataset.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(body),
        });
        if (!response.ok) return;
        const quote = await response.json();
        result.textContent = quote.message || quote.label;
    });
})();
</script>
@endpush
