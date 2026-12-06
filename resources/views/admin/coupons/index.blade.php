@extends('layouts.admin')
@section('title', 'Cupones')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Cupones</h1>
    <a class="btn btn-primary" href="{{ route('admin.coupons.create') }}">Nuevo cupón</a>
</div>
<form method="get" class="card border-0 shadow-sm p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Código</label>
            <input name="q" value="{{ request('q') }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label">Estado</label>
            <select name="status" class="form-select">
                <option value="">Todos</option>
                <option value="active" @selected(request('status') === 'active')>Activo</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactivo</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Vigencia</label>
            <select name="vigencia" class="form-select">
                <option value="">Todas</option>
                <option value="vigente" @selected(request('vigencia') === 'vigente')>Vigente</option>
                <option value="programado" @selected(request('vigencia') === 'programado')>Programado</option>
                <option value="vencido" @selected(request('vigencia') === 'vencido')>Vencido</option>
                <option value="agotado" @selected(request('vigencia') === 'agotado')>Agotado</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Orden</label>
            <select name="sort" class="form-select">
                <option value="created_at" @selected($sort === 'created_at')>Alta</option>
                <option value="code" @selected($sort === 'code')>Código</option>
                <option value="percent" @selected($sort === 'percent')>Porcentaje</option>
                <option value="used_count" @selected($sort === 'used_count')>Usos</option>
                <option value="ends_on" @selected($sort === 'ends_on')>Vencimiento</option>
            </select>
        </div>
        <div class="col-md-2">
            <input type="hidden" name="dir" value="{{ $direction }}">
            <button class="btn btn-outline-secondary w-100">Filtrar</button>
        </div>
    </div>
</form>
<div class="table-responsive">
<table class="table table-sm bg-white shadow-sm align-middle">
<thead><tr><th>Código</th><th>Descripción</th><th>%</th><th>Usos</th><th>Máximo</th><th>Restantes</th><th>Inicio</th><th>Vencimiento</th><th>Estado</th><th></th></tr></thead>
<tbody>
@forelse($coupons as $coupon)
<tr>
    <td>{{ $coupon->code }}</td>
    <td>{{ $coupon->description }}</td>
    <td>{{ rtrim(rtrim(number_format((float) $coupon->percent, 2, ',', ''), '0'), ',') }}%</td>
    <td>{{ $coupon->used_count }}</td>
    <td>{{ $coupon->max_uses }}</td>
    <td>{{ $coupon->remainingUses() }}</td>
    <td>{{ $coupon->starts_on?->format('d/m/Y') ?: '—' }}</td>
    <td>{{ $coupon->ends_on?->format('d/m/Y') ?: '—' }}</td>
    <td>{{ $coupon->is_active ? 'Activo' : 'Inactivo' }}</td>
    <td class="text-nowrap">
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.coupons.show', $coupon) }}">Ver</a>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.coupons.edit', $coupon) }}">Editar</a>
        <form method="post" action="{{ route('admin.coupons.toggle', $coupon) }}" class="d-inline">@csrf
            <button class="btn btn-sm btn-outline-secondary">{{ $coupon->is_active ? 'Desactivar' : 'Activar' }}</button>
        </form>
    </td>
</tr>
@empty
<tr><td colspan="10" class="text-muted p-4">No hay cupones.</td></tr>
@endforelse
</tbody>
</table>
</div>
{{ $coupons->links() }}
@endsection
