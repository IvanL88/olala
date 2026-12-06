@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<h1 class="h4 mb-4">Dashboard</h1>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Pedidos pendientes</div><div class="fs-4 fw-bold">{{ $ordersPending }}</div></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Productos</div><div class="fs-4 fw-bold">{{ $productsCount }}</div></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Stock bajo</div><div class="fs-4 fw-bold">{{ $lowStock }}</div></div></div>
</div>
<h2 class="h6">Últimos pedidos</h2>
<ul class="list-group">
@foreach($recentOrders as $order)
    <li class="list-group-item d-flex justify-content-between"><span>#{{ $order->number }}</span><a href="{{ route('admin.orders.show', $order) }}">Ver</a></li>
@endforeach
</ul>
@endsection