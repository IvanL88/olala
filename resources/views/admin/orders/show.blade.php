@extends('layouts.admin')
@section('title', 'Pedido '.$order->number)
@section('content')
<h1 class="h4">Pedido #{{ $order->number }}</h1>
<p>{{ $order->customer_name }} · {{ $order->customer_email }} · {{ $order->status->label() }}</p>
<ul>@foreach($order->items as $item)<li>{{ $item->product_name }} x{{ $item->quantity }} — {{ \App\Support\Money::ar($item->line_total) }}</li>@endforeach</ul>
<p>Subtotal: {{ \App\Support\Money::ar($order->subtotal) }}</p>
@if((float) $order->coupon_discount > 0)
<p>Cupón {{ $order->coupon_code }} ({{ rtrim(rtrim(number_format((float) $order->coupon_percent, 2, ',', ''), '0'), ',') }}%): −{{ \App\Support\Money::ar((float) $order->coupon_discount) }}</p>
@endif
<p><strong>Total:</strong> {{ \App\Support\Money::ar($order->total) }}</p>

<form method="post" action="{{ route('admin.orders.status', $order) }}" class="card p-3 border-0 shadow-sm" style="max-width:480px">@csrf
    <label class="form-label">Cambiar estado</label>
    <select name="status" class="form-select mb-2">
        @foreach($statuses as $status)
            <option value="{{ $status->value }}" @selected($order->status === $status)>{{ $status->label() }}</option>
        @endforeach
    </select>
    <textarea name="notes" class="form-control mb-2" placeholder="Notas"></textarea>
    <button class="btn btn-primary btn-sm">Actualizar</button>
</form>
@endsection