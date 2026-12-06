<p>Nuevo pedido <strong>#{{ $order->number }}</strong></p>
<p>Cliente: {{ $order->customer_name }} — {{ $order->customer_email }} — {{ $order->customer_phone }}</p>
<p>Total: {{ \App\Support\Money::ar($order->total) }} ({{ $order->payment_modality->label() }})</p>
@if((float) $order->coupon_discount > 0)
<p>Cupón {{ $order->coupon_code }} ({{ rtrim(rtrim(number_format((float) $order->coupon_percent, 2, ',', ''), '0'), ',') }}%): −{{ \App\Support\Money::ar((float) $order->coupon_discount) }}</p>
@endif
<p>Dirección: {{ $order->shipping_street }}, {{ $order->shipping_city }}, {{ $order->shipping_province }}</p>
<p>Envío: {{ app(\App\Services\ShippingService::class)->labelForOrder($order) }}</p>
<ul>@foreach($order->items as $item)<li>{{ $item->product_name }} x{{ $item->quantity }}</li>@endforeach</ul>