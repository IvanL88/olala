@extends('layouts.store')

@section('title', 'Inicio')

@section('content')
    @if($slides->isNotEmpty())
        <section id="homeCarousel" class="home-hero carousel slide" data-bs-ride="carousel" data-bs-interval="5600">
            <div class="carousel-indicators">
                @foreach($slides as $index => $slide)
                    <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="{{ $index }}" @class(['active' => $index === 0]) aria-label="Slide {{ $index + 1 }}"></button>
                @endforeach
            </div>
            <div class="carousel-inner">
                @foreach($slides as $index => $slide)
                    @php
                        $href = $slide->link_url;
                        if (is_string($href) && str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
                            $href = url($href);
                        }
                    @endphp
                    <div @class(['carousel-item', 'active' => $index === 0])>
                        <img src="{{ $slide->imageUrl() }}" class="home-hero-img" alt="{{ $slide->title ?: 'Portada' }}">
                        <div class="home-hero-copy">
                            <p>Temporada de verano</p>
                            <h2>{{ $slide->title ?: 'Mallas para el verano' }}</h2>
                            <div class="home-hero-actions">
                                @if($href)
                                    <a class="btn-buy" href="{{ $href }}">Ver colección</a>
                                @endif
                                <a class="btn-ghost" href="{{ route('catalog.index') }}">Comprar ahora</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#homeCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Anterior</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#homeCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Siguiente</span>
            </button>
        </section>
    @else
        <section class="home-hero home-hero--plain">
            <div class="home-hero-copy">
                <p>Temporada de verano</p>
                <h2>Más que trajes de baño, momentos inolvidables</h2>
                <div class="home-hero-actions">
                    <a class="btn-buy" href="{{ route('catalog.index') }}">Comprar ahora</a>
                </div>
            </div>
        </section>
    @endif

    <section class="home-block">
        <div class="section-head">
            <h2>Colecciones</h2>
            <a href="{{ route('catalog.index') }}">Ver todo</a>
        </div>
        <div class="collection-grid">
            @foreach($categories as $category)
                @php
                    $lookbook = [
                        'ellas' => 'ellas.jpg',
                        'ellos' => 'ellos.jpg',
                        'natacion' => 'natacion.jpg',
                        'deportivo' => 'deportivo.jpg',
                        'accesorios' => 'accesorios.jpg',
                        'sale' => 'sale.jpg',
                    ];
                    $stored = (string) $category->image_path;
                    $isPlaceholder = $stored === '' || str_contains($stored, 'images/categories/');
                    if (! $isPlaceholder) {
                        $tile = str_starts_with($stored, 'http') ? $stored : asset($stored);
                    } else {
                        $tile = asset('images/lookbook/'.($lookbook[$category->slug] ?? 'ofertas.jpg')).'?v=2';
                    }
                @endphp
                <a class="collection-tile" href="{{ route('category.show', $category->slug) }}" style="background-image: url('{{ $tile }}')">
                    <span>{{ $category->name }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <a class="promo-band" href="{{ route('category.show', 'ofertas') }}">
        <span>Ofertas</span>
        <strong>3 cuotas sin interés en el precio con tarjeta.</strong>
    </a>

    <section class="home-block">
        <div class="section-head">
            <h2>Destacados</h2>
        </div>
        <div class="row g-3 g-md-4">
            @foreach($featured as $product)
                <div class="col-6 col-md-4"><x-product-card :product="$product" /></div>
            @endforeach
        </div>
    </section>

    <section class="benefit-row">
        <article>
            <h3>3 cuotas sin interés</h3>
            <p>En el precio con tarjeta.</p>
        </article>
        <article>
            <h3>Envío gratis en Bahía Blanca</h3>
            <p>Con código postal 8000.</p>
        </article>
        <article>
            <h3>Envíos a todo el país</h3>
            <p>Fuera de Bahía Blanca, el costo queda a consultar.</p>
        </article>
        <article>
            <h3>WhatsApp</h3>
            <p>Consultas sobre talles y pedidos.</p>
        </article>
    </section>

    <section class="home-block">
        <div class="section-head">
            <h2>Novedades</h2>
        </div>
        <div class="row g-3 g-md-4">
            @foreach($news as $product)
                <div class="col-6 col-md-4"><x-product-card :product="$product" /></div>
            @endforeach
        </div>
    </section>
@endsection
