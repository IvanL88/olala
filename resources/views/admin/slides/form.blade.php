@extends('layouts.admin')
@section('title', $slide ? 'Editar slide' : 'Nuevo slide')
@section('content')
<h1 class="h4 mb-3">{{ $slide ? 'Editar slide' : 'Nuevo slide' }}</h1>
<form method="post" enctype="multipart/form-data" action="{{ $slide ? route('admin.slides.update', $slide) : route('admin.slides.store') }}" class="card border-0 shadow-sm p-4" style="max-width:640px">
    @csrf
    @if($slide) @method('PUT') @endif
    <div class="mb-3">
        <label class="form-label">Título (texto alternativo)</label>
        <input name="title" value="{{ old('title', $slide->title ?? '') }}" class="form-control" maxlength="125">
    </div>
    <div class="mb-3">
        <label class="form-label">Enlace</label>
        <input name="link_url" value="{{ old('link_url', $slide->link_url ?? '') }}" class="form-control" maxlength="255" placeholder="/categoria/ellas o una URL">
    </div>
    <div class="mb-3">
        <label class="form-label">Orden</label>
        <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $slide->sort_order ?? 0) }}" class="form-control">
    </div>
    <div class="mb-3">
        <label class="form-label">Imagen</label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control" @required(! $slide)>
        @error('image')<div class="text-danger small">{{ $message }}</div>@enderror
        @if($slide)
            <img src="{{ $slide->imageUrl() }}" alt="" class="rounded mt-2" style="width:100%;max-height:180px;object-fit:cover">
        @endif
    </div>
    <label class="form-check mb-3">
        <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $slide->is_active ?? true))>
        <span class="form-check-label">Activo</span>
    </label>
    <button class="btn btn-primary">Guardar</button>
    <a class="btn btn-link" href="{{ route('admin.slides.index') }}">Volver</a>
</form>
@endsection
