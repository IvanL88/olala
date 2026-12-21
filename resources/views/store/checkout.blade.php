@extends('layouts.store')

@section('title', 'Checkout')

@section('content')
<h1 class="page-title">Finalizar compra</h1>
<div class="row g-4">
    <div class="col-lg-7">
        @include('store.partials.coupon')
        <form method="post" action="{{ route('checkout.store') }}" class="shop-panel">
            @csrf
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Nombre</label><input name="customer_name" class="form-control" value="{{ old('customer_name') }}" required></div>
                <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="customer_email" class="form-control" value="{{ old('customer_email') }}" required></div>
                <div class="col-md-6"><label class="form-label">Teléfono</label><input name="customer_phone" class="form-control" value="{{ old('customer_phone') }}"></div>
                <div class="col-12"><label class="form-label">Dirección</label><input name="shipping_street" class="form-control" value="{{ old('shipping_street') }}" required></div>
                <div class="col-md-5"><label class="form-label">Localidad</label><input name="shipping_city" class="form-control" value="{{ old('shipping_city', 'Bahía Blanca') }}" required></div>
                <div class="col-md-5"><label class="form-label">Provincia</label><input name="shipping_province" class="form-control" value="{{ old('shipping_province', 'Buenos Aires') }}" required></div>
                <div class="col-md-2"><label class="form-label">CP</label><input id="shipping-postal-code" name="shipping_postal_code" class="form-control" inputmode="numeric" maxlength="4" value="{{ old('shipping_postal_code', '8000') }}" required></div>
            </div>
            <p id="shipping-message" class="small text-muted mt-3 mb-0">{{ $shippingQuote['message'] }}</p>
            <p class="small text-muted mt-1 mb-0">El método de envío y su costo se coordinan con vos después de confirmar el pedido.</p>
            @error('shipping_postal_code')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            <button type="submit" class="btn-buy btn-buy--block">Confirmar pedido</button>
        </form>
    </div>
    <div class="col-lg-5">
        @php $productsTotal = round($subtotal - ($couponQuote['discount'] ?? 0), 2); @endphp
        <div class="shop-panel" id="checkout-summary" data-products-total="{{ $productsTotal }}">
            <h2 class="h6 fw-bold">Resumen</h2>
            <p class="small mb-2">Modalidad: {{ $modality->label() }}</p>
            <ul class="list-unstyled small mb-3">
                @foreach($lines as $line)
                    <li class="d-flex justify-content-between"><span>{{ $line['product']->name }} x{{ $line['quantity'] }}</span><span>{{ \App\Support\Money::ar($line['line_total']) }}</span></li>
                @endforeach
            </ul>
            <p class="mb-1">Subtotal: {{ \App\Support\Money::ar($subtotal) }}</p>
            @if(($couponQuote['discount'] ?? 0) > 0)
                <p class="mb-1">Cupón {{ $couponQuote['coupon']->code }} ({{ rtrim(rtrim(number_format((float) $couponQuote['coupon']->percent, 2, ',', ''), '0'), ',') }}%): −{{ \App\Support\Money::ar($couponQuote['discount']) }}</p>
            @elseif($couponCode && ($couponQuote['error'] ?? null))
                <p class="text-danger small">{{ $couponQuote['error'] }}</p>
            @endif
            @if($modality === \App\Enums\PaymentModality::List)
                <p class="mb-1">3 cuotas sin interés de {{ \App\Support\Money::ar(round($productsTotal / 3, 2)) }}</p>
            @endif
            <p class="mb-1">Envío: <span id="shipping-label">{{ $shippingQuote['label'] }}</span></p>
            <p class="mb-0 fw-semibold">Total: <span id="order-total">{{ \App\Support\Money::ar($productsTotal + $shippingQuote['cost']) }}</span></p>
            <p class="small text-muted mb-0">El cupón no descuenta el envío.</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('shipping-postal-code');
    const summary = document.getElementById('checkout-summary');
    if (!input || !summary) return;
    const productsTotal = Number(summary.dataset.productsTotal || '0');
    const formatMoney = (amount) => '$ ' + amount.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let timer;
    const refresh = async () => {
        const response = await fetch(@json(route('checkout.quote')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ shipping_postal_code: input.value }),
        });
        if (!response.ok) return;
        const quote = await response.json();
        document.getElementById('shipping-label').textContent = quote.label;
        document.getElementById('shipping-message').textContent = quote.message;
        document.getElementById('order-total').textContent = formatMoney(productsTotal + Number(quote.cost || 0));
    };
    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(refresh, 300);
    });
})();
</script>
@endpush