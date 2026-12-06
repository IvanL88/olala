@extends('layouts.store', ['promoText' => null])

@section('title', $category->name)

@section('content')
    <h1 class="page-title">{{ $category->name }}</h1>
    @if($category->description)
        <p class="page-lead">{{ $category->description }}</p>
    @endif
    <div class="row g-3 g-md-4">
        @forelse($products as $product)
            <div class="col-6 col-md-4"><x-product-card :product="$product" /></div>
        @empty
            <p>No hay productos publicados en esta categoría.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
@endsection