@extends('layouts.admin')
@section('title', 'Productos')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Productos</h1>
    <a class="btn btn-primary" href="{{ route('admin.products.create') }}">Nuevo producto</a>
</div>

@if($pendingSizes->isNotEmpty())
    <div class="alert alert-warning">
        <strong>Talles en letras, sin equivalencia numérica.</strong>
        Estos productos siguen en S, M, L o XL. No se convirtieron a números porque no hay una tabla que diga a qué talle infantil corresponde cada letra. Hay que editarlos y cargar 2, 4, 6, 8, 10, 12 o 14.
        <ul class="mb-0 mt-2">
            @foreach($pendingSizes as $item)
                <li>
                    <a href="{{ route('admin.products.edit', $item['product']) }}">{{ $item['product']->name }}</a>
                    — {{ implode(', ', $item['sizes']) }}
                </li>
            @endforeach
        </ul>
    </div>
@endif

<form method="get" class="card border-0 shadow-sm p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Buscar</label>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nombre o SKU">
        </div>
        <div class="col-md-3">
            <label class="form-label">Categoría</label>
            <select name="category" class="form-select">
                <option value="">Todas</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Estado</label>
            <select name="status" class="form-select">
                <option value="">Todos</option>
                <option value="published" @selected(request('status') === 'published')>Publicado</option>
                <option value="draft" @selected(request('status') === 'draft')>Borrador</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Orden</label>
            <select name="orden" class="form-select">
                @php
                    $orden = $sort.'-'.$direction;
                @endphp
                <option value="created_at-desc" @selected($orden === 'created_at-desc')>Más nuevos</option>
                <option value="created_at-asc" @selected($orden === 'created_at-asc')>Más viejos</option>
                <option value="name-asc" @selected($orden === 'name-asc')>Nombre A-Z</option>
                <option value="name-desc" @selected($orden === 'name-desc')>Nombre Z-A</option>
                <option value="transfer_price-asc" @selected($orden === 'transfer_price-asc')>Precio menor</option>
                <option value="transfer_price-desc" @selected($orden === 'transfer_price-desc')>Precio mayor</option>
            </select>
        </div>
        <div class="col-12 d-flex flex-wrap gap-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="out_of_stock" value="1" id="out-of-stock" @checked(request()->boolean('out_of_stock'))>
                <label class="form-check-label" for="out-of-stock">Sin stock</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="low_stock" value="1" id="low-stock" @checked(request()->boolean('low_stock'))>
                <label class="form-check-label" for="low-stock">Stock bajo</label>
            </div>
            <button class="btn btn-outline-secondary btn-sm">Filtrar</button>
        </div>
    </div>
</form>

<div class="table-responsive">
<table class="table table-sm bg-white shadow-sm align-middle">
<thead>
<tr>
    <th>Foto</th>
    <th>Nombre</th>
    <th>Categoría</th>
    <th>Transferencia</th>
    <th>Precio con tarjeta</th>
    <th>Disponible</th>
    <th>Estado</th>
    <th>Alta</th>
    <th></th>
</tr>
</thead>
<tbody>
@forelse($products as $product)
<tr>
    <td style="width:64px">
        @if($product->primaryImage)
            <img src="{{ $product->primaryImage->thumbUrl() }}" alt="" width="48" height="48" class="rounded" style="object-fit:cover">
        @endif
    </td>
    <td>
        <div class="fw-semibold">{{ $product->name }}</div>
        <div class="small text-muted">{{ $product->sku }}</div>
    </td>
    <td>{{ $product->category->name ?? '—' }}</td>
    <td>{{ \App\Support\Money::ar((float) $product->transfer_price) }}</td>
    <td>{{ \App\Support\Money::ar((float) $product->list_price) }}</td>
    <td>{{ $product->availableQuantity() }}</td>
    <td>{{ $product->is_published ? 'Publicado' : 'Borrador' }}</td>
    <td>{{ $product->created_at->format('d/m/Y') }}</td>
    <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.products.show', $product) }}">Ver</a>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.products.edit', $product) }}">Editar</a>
        <form method="post" action="{{ route('admin.products.duplicate', $product) }}" class="d-inline">@csrf
            <button class="btn btn-sm btn-outline-secondary">Duplicar</button>
        </form>
        <form method="post" action="{{ route('admin.products.publish', $product) }}" class="d-inline">@csrf
            <button class="btn btn-sm btn-outline-secondary">{{ $product->is_published ? 'Despublicar' : 'Publicar' }}</button>
        </form>
        <form method="post" action="{{ route('admin.products.destroy', $product) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este producto? Los pedidos y el historial de stock se conservan.')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger">Eliminar</button>
        </form>
    </td>
</tr>
@empty
<tr><td colspan="9" class="text-muted p-4">No hay productos con esos filtros.</td></tr>
@endforelse
</tbody>
</table>
</div>
{{ $products->links() }}
@endsection
