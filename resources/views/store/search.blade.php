@extends('layouts.store')

@section('title', 'Buscar')

@section('content')
    <h1 class="h3 fw-bold mb-3">Buscar</h1>
    <form method="get" action="{{ route('search') }}" class="row g-2 mb-4">
        <div class="col-md-8">
            <input name="q" value="{{ $term }}" class="form-control" placeholder="Nombre, descripción, categoría o talle" autofocus>
        </div>
        <div class="col-md-4">
            <button class="btn w-100" style="background: var(--olala-accent); color: var(--olala-ink); font-weight:700">Buscar</button>
        </div>
    </form>
    @if(mb_strlen($term) < 2)
        <p>Escribí al menos 2 letras.</p>
    @else
        <div class="row g-3">
            @forelse($products as $product)
                <div class="col-6 col-md-3"><x-product-card :product="$product" /></div>
            @empty
                <p>No encontramos productos para “{{ $term }}”.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $products->links() }}</div>
    @endif
@endsection
