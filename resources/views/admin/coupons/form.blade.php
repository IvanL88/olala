@extends('layouts.admin')
@section('title', $coupon ? 'Editar cupón' : 'Nuevo cupón')
@section('content')
@php
    $active = session()->hasOldInput() ? (bool) old('is_active') : (bool) ($coupon->is_active ?? true);
@endphp
<h1 class="h4 mb-3">{{ $coupon ? $coupon->code : 'Nuevo cupón' }}</h1>
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<form method="post" action="{{ $coupon ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="card border-0 shadow-sm p-4" style="max-width:720px">
    @csrf
    @if($coupon) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Código</label>
            <input name="code" value="{{ old('code', $coupon->code ?? '') }}" class="form-control" required maxlength="40" pattern="[A-Za-z0-9_-]+">
            @error('code')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label">Porcentaje</label>
            <input type="number" name="percent" value="{{ old('percent', $coupon->percent ?? '') }}" class="form-control" required min="0.01" max="100" step="0.01">
            @error('percent')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label">Descripción interna</label>
            <input name="description" value="{{ old('description', $coupon->description ?? '') }}" class="form-control" maxlength="125">
        </div>
        <div class="col-md-4">
            <label class="form-label">Usos máximos</label>
            <input type="number" name="max_uses" value="{{ old('max_uses', $coupon->max_uses ?? 1) }}" class="form-control" required min="1">
            @error('max_uses')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label">Inicio</label>
            <input type="date" name="starts_on" value="{{ old('starts_on', $coupon?->starts_on?->format('Y-m-d')) }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label">Vencimiento</label>
            <input type="date" name="ends_on" value="{{ old('ends_on', $coupon?->ends_on?->format('Y-m-d')) }}" class="form-control">
            @error('ends_on')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="coupon-active" @checked($active)>
                <label class="form-check-label" for="coupon-active">Activo</label>
            </div>
        </div>
        @if($coupon)
            <div class="col-12 small text-muted">Usos realizados: {{ $coupon->used_count }}. Restantes: {{ $coupon->remainingUses() }}.</div>
        @endif
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary">Guardar</button>
        <a class="btn btn-link" href="{{ route('admin.coupons.index') }}">Cancelar</a>
    </div>
</form>
@endsection
