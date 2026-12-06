@extends('layouts.admin')
@section('title', 'Inventario')
@section('content')
<h1 class="h4 mb-3">Inventario</h1>
<table class="table table-sm bg-white shadow-sm">
<thead><tr><th>Producto</th><th>Variante</th><th>En stock</th><th>Reservado</th><th>Disponible</th><th>Acciones</th></tr></thead>
<tbody>
@foreach($items as $item)
<tr>
    <td>{{ $item->product->name }}</td>
    <td>{{ $item->variant?->label() ?? 'Único' }}</td>
    <td>{{ $item->qty_on_hand }}</td>
    <td>{{ $item->qty_reserved }}</td>
    <td @class(['text-danger fw-bold' => $item->isLowStock()])>{{ $item->available() }}</td>
    <td class="text-nowrap">
        <form method="post" action="{{ route('admin.inventory.inbound', $item) }}" class="d-inline">@csrf
            <input type="hidden" name="quantity" value="5">
            <button class="btn btn-sm btn-outline-success">+5</button>
        </form>
    </td>
</tr>
@endforeach
</tbody>
</table>
<h2 class="h6 mt-4">Últimos movimientos</h2>
<ul class="list-group small">
@foreach($movements as $m)
<li class="list-group-item">{{ $m->created_at }} · {{ $m->type->value }} · {{ $m->quantity }} · {{ $m->stockItem->product->name }}</li>
@endforeach
</ul>
@endsection