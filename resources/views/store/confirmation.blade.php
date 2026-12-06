@extends('layouts.store')

@section('title', 'Pedido confirmado')

@section('content')
<div class="shop-panel confirm-panel">
    <h1 class="h4 fw-bold text-success">¡Pedido registrado!</h1>
    <p class="mb-1">Número de pedido: <strong>#{{ $order->number }}</strong></p>
    @if((float) $order->coupon_discount > 0)
        <p class="text-muted mb-1">Cupón {{ $order->coupon_code }} ({{ rtrim(rtrim(number_format((float) $order->coupon_percent, 2, ',', ''), '0'), ',') }}%): −{{ \App\Support\Money::ar((float) $order->coupon_discount) }}</p>
    @endif
    <p class="text-muted">Total: {{ \App\Support\Money::ar($order->total) }} ({{ $order->payment_modality->label() }})</p>
    <p class="text-muted">Envío: {{ app(\App\Services\ShippingService::class)->labelForOrder($order) }}</p>
    @if($order->payment_modality === \App\Enums\PaymentModality::List)
        <p class="text-muted">3 cuotas sin interés de {{ \App\Support\Money::ar(round(((float) $order->subtotal - (float) $order->coupon_discount) / 3, 2)) }}</p>
    @endif
    <p>Coordiná el pago por WhatsApp enviando tu número de pedido.</p>
    @php
        $wa = preg_replace('/\D+/', '', (string) \App\Models\Setting::get('whatsapp_number', '5492915551234'));
        $msg = rawurlencode("Hola, realicé una compra en la tienda y quisiera coordinar el pago. Mi número de pedido es #{$order->number}.");
    @endphp
    <a href="https://wa.me/{{ $wa }}?text={{ $msg }}" class="btn-buy">Coordinar por WhatsApp</a>
    <a href="{{ route('home') }}" class="btn btn-link">Volver al inicio</a>
</div>
@endsection