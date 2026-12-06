@props(['product', 'pricing' => app(\App\Services\PricingService::class)])
@php
    $prices = $pricing->formatPrices($product);
    $img = $product->primaryImage;
@endphp
<article class="product-tile">
    <a href="{{ route('product.show', $product->slug) }}">
        <div class="product-tile-media">
            @if($product->is_new)<span class="product-tag">Nuevo</span>@endif
            @if($product->is_featured)<span class="product-tag product-tag--soft">Destacado</span>@endif
            <img src="{{ $img?->url() ?: asset('images/brand/logo-header.png') }}" alt="{{ $product->name }}">
        </div>
        <div class="product-tile-body">
            <p class="product-tile-cat">{{ $product->category->name ?? '' }}</p>
            <h2>{{ $product->name }}</h2>
            <p class="product-tile-price">{{ \App\Support\Money::ar($prices['transfer']) }} <span>Transferencia</span></p>
            <p class="product-tile-alt">Efectivo {{ \App\Support\Money::ar($prices['cash']) }} · Precio con tarjeta {{ \App\Support\Money::ar($prices['list']) }}</p>
            <p class="product-tile-installments">3 cuotas sin interés de {{ \App\Support\Money::ar(round($prices['list'] / 3, 2)) }}</p>
        </div>
    </a>
</article>
