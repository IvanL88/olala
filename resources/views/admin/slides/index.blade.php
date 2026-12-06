@extends('layouts.admin')
@section('title', 'Portada')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Portada</h1>
    <a class="btn btn-primary" href="{{ route('admin.slides.create') }}">Nuevo slide</a>
</div>
<div class="row g-3">
    @forelse($slides as $slide)
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <img src="{{ $slide->imageUrl() }}" alt="{{ $slide->title }}" class="card-img-top" style="height:160px;object-fit:cover">
                <div class="card-body">
                    <strong>{{ $slide->title ?: 'Sin título' }}</strong>
                    <p class="small text-muted mb-2">Orden {{ $slide->sort_order }} · {{ $slide->is_active ? 'Activo' : 'Oculto' }}</p>
                    <a href="{{ route('admin.slides.edit', $slide) }}">Editar</a>
                    <form method="post" action="{{ route('admin.slides.destroy', $slide) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este slide?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-link btn-sm text-danger">Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <p>Todavía no hay slides. La portada muestra el texto de bienvenida.</p>
    @endforelse
</div>
@endsection
