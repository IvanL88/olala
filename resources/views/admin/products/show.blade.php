@extends('layouts.admin')
@section('title', $product->name)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $product->name }}</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-primary" href="{{ route('admin.products.edit', $product) }}">Editar</a>
        @if($product->is_published)
            <a class="btn btn-outline-secondary" href="{{ route('product.show', $product->slug) }}" target="_blank">Ver en la tienda</a>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm p-4">
            <p class="mb-1"><strong>SKU:</strong> {{ $product->sku ?: '—' }}</p>
            <p class="mb-1"><strong>Categoría:</strong> {{ $product->category->name ?? '—' }}</p>
            <p class="mb-1"><strong>Estado:</strong> {{ $product->is_published ? 'Publicado' : 'Borrador' }}</p>
            <p class="mb-1"><strong>Destacado:</strong> {{ $product->is_featured ? 'Sí' : 'No' }}</p>
            @if($product->brand)<p class="mb-1"><strong>Marca:</strong> {{ $product->brand }}</p>@endif
            @if($product->short_description)<p class="mt-3 mb-1">{{ $product->short_description }}</p>@endif
            @if($product->description)<p class="text-muted">{!! nl2br(e($product->description)) !!}</p>@endif
            <p class="mb-0">
                Transferencia {{ \App\Support\Money::ar((float) $product->transfer_price) }}
                · Precio con tarjeta {{ \App\Support\Money::ar((float) $product->list_price) }}
            </p>
        </div>

        @if($product->size_chart_image)
            <div class="card border-0 shadow-sm p-4 mt-3">
                <h2 class="h6">Guía de talles</h2>
                <img src="{{ $product->sizeChartImageUrl() }}" alt="Guía de talles de {{ $product->name }}" style="display:block;width:100%;height:auto;object-fit:contain">
            </div>
        @endif

        @if($product->has_variants)
            <div class="card border-0 shadow-sm p-4 mt-3">
                <h2 class="h6">Variantes</h2>
                @php
                    $letterSizes = $product->variants->where('is_active', true)->flatMap->attributeValues
                        ->filter(fn ($value) => $value->attribute?->slug === 'talle' && ! \App\Support\Sizes::isNumeric((string) $value->value))
                        ->pluck('value')->unique();
                @endphp
                @if($letterSizes->isNotEmpty())
                    <p class="text-warning small">Talles en letras ({{ $letterSizes->join(', ') }}). No hay equivalencia numérica cargada. Corregilos desde Editar.</p>
                @endif
                <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Variante</th><th>SKU</th><th>Activa</th><th>Físico</th><th>Reservado</th><th>Disponible</th></tr></thead>
                    <tbody>
                    @foreach($product->variants as $variant)
                        <tr>
                            <td>{{ $variant->label() }}</td>
                            <td>{{ $variant->sku }}</td>
                            <td>{{ $variant->is_active ? 'Sí' : 'No' }}</td>
                            <td>{{ $variant->stockItem?->qty_on_hand ?? 0 }}</td>
                            <td>{{ $variant->stockItem?->qty_reserved ?? 0 }}</td>
                            <td>{{ $variant->stockItem?->available() ?? 0 }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        @else
            <div class="card border-0 shadow-sm p-4 mt-3">
                <p class="mb-0">Físico {{ $product->defaultStockItem?->qty_on_hand ?? 0 }} · Reservado {{ $product->defaultStockItem?->qty_reserved ?? 0 }} · Disponible {{ $product->defaultStockItem?->available() ?? 0 }}</p>
            </div>
        @endif
    </div>
    <div class="col-lg-4">
        <div class="d-flex flex-wrap gap-2">
            @foreach($product->images as $image)
                <img src="{{ $image->thumbUrl() }}" alt="" class="rounded" width="96" height="96" style="object-fit:cover">
            @endforeach
        </div>
    </div>
</div>
@endsection
