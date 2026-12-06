@extends('layouts.admin')
@section('title', $coupon->code)
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $coupon->code }}</h1>
    <a class="btn btn-outline-primary" href="{{ route('admin.coupons.edit', $coupon) }}">Editar</a>
</div>
<div class="card border-0 shadow-sm p-4 mb-3">
    <p class="mb-1">{{ $coupon->description }}</p>
    <p class="mb-1">Descuento: {{ rtrim(rtrim(number_format((float) $coupon->percent, 2, ',', ''), '0'), ',') }}%</p>
    <p class="mb-1">Usos: {{ $coupon->used_count }} / {{ $coupon->max_uses }} (quedan {{ $coupon->remainingUses() }})</p>
    <p class="mb-1">Inicio: {{ $coupon->starts_on?->format('d/m/Y') ?: 'Sin fecha' }}</p>
    <p class="mb-1">Vencimiento: {{ $coupon->ends_on?->format('d/m/Y') ?: 'Sin fecha' }}</p>
    <p class="mb-0">Estado: {{ $coupon->is_active ? 'Activo' : 'Inactivo' }}</p>
</div>
<h2 class="h6">Historial de usos</h2>
<table class="table table-sm bg-white shadow-sm">
<thead><tr><th>Pedido</th><th>Fecha</th><th>%</th><th>Importe</th><th>Estado</th></tr></thead>
<tbody>
@forelse($coupon->redemptions as $use)
<tr>
    <td>@if($use->order)<a href="{{ route('admin.orders.show', $use->order) }}">{{ $use->order->number }}</a>@else — @endif</td>
    <td>{{ $use->created_at->format('d/m/Y H:i') }}</td>
    <td>{{ rtrim(rtrim(number_format((float) $use->percent, 2, ',', ''), '0'), ',') }}%</td>
    <td>{{ \App\Support\Money::ar((float) $use->amount) }}</td>
    <td>{{ $use->status === 'released' ? 'Liberado' : 'Aplicado' }}</td>
</tr>
@empty
<tr><td colspan="5" class="text-muted p-3">Todavía no se usó.</td></tr>
@endforelse
</tbody>
</table>
@endsection