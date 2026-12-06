@extends('layouts.admin')
@section('title', 'Pedidos')
@section('content')
<h1 class="h4 mb-3">Pedidos</h1>
<table class="table table-sm bg-white shadow-sm">
<thead><tr><th>Número</th><th>Cliente</th><th>Total</th><th>Estado</th><th></th></tr></thead>
<tbody>
@foreach($orders as $order)
<tr>
    <td>{{ $order->number }}</td>
    <td>{{ $order->customer_name }}</td>
    <td>{{ \App\Support\Money::ar($order->total) }}</td>
    <td>{{ $order->status->label() }}</td>
    <td><a href="{{ route('admin.orders.show', $order) }}">Ver</a></td>
</tr>
@endforeach
</tbody>
</table>
{{ $orders->links() }}
@endsection