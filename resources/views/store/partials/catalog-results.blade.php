<div class="catalog-toolbar">
    <p class="catalog-count mb-0">{{ $products->total() }} {{ $products->total() === 1 ? 'producto' : 'productos' }}</p>
    @if($chips !== [])
        <div class="catalog-chips">
            @foreach($chips as $chip)
                <a class="catalog-chip" href="{{ $chip['url'] }}">{{ $chip['label'] }} <span aria-hidden="true">×</span></a>
            @endforeach
            <a class="catalog-clear" href="{{ route('catalog.index') }}">Limpiar</a>
        </div>
    @endif
</div>

<div class="row g-3">
    @forelse($products as $product)
        <div class="col-6 col-md-4"><x-product-card :product="$product" /></div>
    @empty
        <p class="mb-0">No hay productos con esos filtros.</p>
    @endforelse
</div>

@if($products->hasPages())
    <div class="catalog-pager mt-4">{{ $products->links() }}</div>
@endif
