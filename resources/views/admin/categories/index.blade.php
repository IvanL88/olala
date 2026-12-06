@extends('layouts.admin')
@section('title', 'Categorías')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Categorías</h1>
    <a class="btn btn-primary" href="{{ route('admin.categories.create') }}">Nueva</a>
</div>
<div class="table-responsive card border-0 shadow-sm">
    <table class="table mb-0 align-middle">
        <thead><tr><th>Nombre</th><th>Tipo</th><th>Orden</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @foreach($categories as $category)
            <tr>
                <td>{{ $category->name }} <span class="text-muted small">/{{ $category->slug }}</span></td>
                <td>{{ ['primary' => 'Principal', 'extra' => 'Extra', 'featured' => 'Ofertas'][$category->kind] ?? $category->kind }}</td>
                <td>{{ $category->sort_order }}</td>
                <td>{{ $category->is_active ? 'Visible' : 'Oculta' }}</td>
                <td class="text-end">
                    <a href="{{ route('admin.categories.edit', $category) }}">Editar</a>
                    <form method="post" action="{{ route('admin.categories.toggle', $category) }}" class="d-inline">@csrf
                        <button class="btn btn-link btn-sm">{{ $category->is_active ? 'Ocultar' : 'Mostrar' }}</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<p class="small text-muted mt-3 mb-0">Ellas y Ellos son la categoría principal de cada producto. El resto se puede sumar. Ofertas sigue listando los destacados.</p>
@endsection
