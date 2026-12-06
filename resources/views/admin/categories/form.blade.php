@extends('layouts.admin')
@section('title', $category ? 'Editar categoría' : 'Nueva categoría')
@section('content')
<h1 class="h4 mb-3">{{ $category ? $category->name : 'Nueva categoría' }}</h1>
<form method="post" action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="card border-0 shadow-sm p-4" style="max-width:640px">
    @csrf
    @if($category) @method('PUT') @endif
    <div class="mb-3">
        <label class="form-label">Nombre</label>
        <input name="name" value="{{ old('name', $category->name ?? '') }}" class="form-control" required maxlength="125">
        @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label">Descripción</label>
        <textarea name="description" class="form-control" rows="3">{{ old('description', $category->description ?? '') }}</textarea>
    </div>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Orden</label>
            <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label">Tipo</label>
            @php $locked = $category && in_array($category->slug, ['ellas', 'ellos', 'ofertas'], true); @endphp
            <select name="kind" class="form-select" @disabled($locked)>
                @foreach(['primary' => 'Principal (Ellas / Ellos)', 'extra' => 'Extra', 'featured' => 'Ofertas (destacados)'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('kind', $category->kind ?? 'extra') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @if($locked)
                <input type="hidden" name="kind" value="{{ $category->kind }}">
            @endif
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <label class="form-check">
                <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $category->is_active ?? true))>
                <span class="form-check-label">Visible</span>
            </label>
        </div>
    </div>
    <button class="btn btn-primary mt-4">Guardar</button>
    <a class="btn btn-link" href="{{ route('admin.categories.index') }}">Volver</a>
</form>
@endsection
