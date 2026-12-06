@extends('layouts.store')

@section('title', 'Carrito')

@section('content')
<h1 class="page-title">Carrito</h1>

@if($stockErrors)
    <div class="alert alert-warning">{{ implode(' ', $stockErrors) }}</div>
@endif

<form method="post" action="{{ route('cart.modality') }}" class="shop-panel">
    @csrf
    <label class="form-label fw-semibold">Modalidad de pago</label>
    <div class="d-flex flex-wrap gap-3">
        @foreach(\App\Enums\PaymentModality::cases() as $m)
            <label class="form-check">
                <input type="radio" name="payment_modality" value="{{ $m->value }}" class="form-check-input" @checked($modality === $m) onchange="this.form.submit()">
                <span class="form-check-label">{{ $m->label() }}</span>
            </label>
        @endforeach
    </div>
</form>

@if(empty($lines))
    <p>Tu carrito está vacío. <a href="{{ route('home') }}">Seguir comprando</a></p>
@else
    <div class="table-responsive shop-panel shop-panel--flat">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Subtotal</th><th></th></tr></thead>
            <tbody>
            @foreach($lines as $line)
                <tr>
                    <td>
                        <strong>{{ $line['product']->name }}</strong>
                        @if($line['variant_label'])<br><small class="text-muted">{{ $line['variant_label'] }}</small>@endif
                    </td>
                    <td>
                        <form method="post" action="{{ route('cart.update') }}">@csrf
                            <input type="hidden" name="index" value="{{ $line['index'] }}">
                            <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="0" class="form-control form-control-sm" style="width:80px" onchange="this.form.submit()">
                        </form>
                    </td>
                    <td>{{ \App\Support\Money::ar($line['unit_display']) }}</td>
                    <td>{{ \App\Support\Money::ar($line['line_total']) }}</td>
                    <td>
                        <form method="post" action="{{ route('cart.remove', $line['index']) }}">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Quitar</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @include('store.partials.coupon')
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <div>Subtotal: {{ \App\Support\Money::ar($subtotal) }}</div>
            @if(($couponQuote['discount'] ?? 0) > 0)
                <div>Cupón {{ $couponQuote['coupon']->code }} ({{ rtrim(rtrim(number_format((float) $couponQuote['coupon']->percent, 2, ',', ''), '0'), ',') }}%): −{{ \App\Support\Money::ar($couponQuote['discount']) }}</div>
                <strong class="fs-5">Total: {{ \App\Support\Money::ar($subtotal - $couponQuote['discount']) }}</strong>
            @else
                <strong class="fs-5">Total: {{ \App\Support\Money::ar($subtotal) }}</strong>
            @endif
            @if($modality === \App\Enums\PaymentModality::List)
                <div class="small">3 cuotas sin interés de {{ \App\Support\Money::ar(round(($subtotal - ($couponQuote['discount'] ?? 0)) / 3, 2)) }}</div>
            @endif
        </div>
        <a href="{{ route('checkout.create') }}" class="btn-buy">Finalizar compra</a>
    </div>
@endif
@endsection