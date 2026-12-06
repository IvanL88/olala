<p>Hola {{ $order->customer_name }},</p>
<p>Recibimos tu pedido <strong>#{{ $order->number }}</strong> el {{ $order->created_at->format('d/m/Y H:i') }}.</p>
<ul>
@foreach($order->items as $item)
    <li>{{ $item->product_name }} @if($item->variant_label)({{ $item->variant_label }})@endif x{{ $item->quantity }} — {{ \App\Support\Money::ar($item->line_total) }}</li>
@endforeach
</ul>
<p>Modalidad: {{ $order->payment_modality->label() }}<br>
Subtotal: {{ \App\Support\Money::ar($order->subtotal) }}<br>
@if((float) $order->coupon_discount > 0)
Cupón {{ $order->coupon_code }} ({{ rtrim(rtrim(number_format((float) $order->coupon_percent, 2, ',', ''), '0'), ',') }}%): −{{ \App\Support\Money::ar((float) $order->coupon_discount) }}<br>
@endif
Envío: {{ app(\App\Services\ShippingService::class)->labelForOrder($order) }}<br>
<strong>Total: {{ \App\Support\Money::ar($order->total) }}</strong></p>
<p>Entrega: {{ $order->shipping_street }}, {{ $order->shipping_city }}, {{ $order->shipping_province }}</p>
<p>Para coordinar el pago, escribinos por WhatsApp: <a href="{{ $whatsappUrl }}">abrir chat</a></p>