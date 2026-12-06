<div class="shop-panel">
    <form method="post" action="{{ route('cart.coupon') }}" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-6">
            <label class="form-label" for="coupon-code">Cupón</label>
            <input id="coupon-code" name="code" value="{{ old('code', $couponCode) }}" class="form-control" maxlength="40" pattern="[A-Za-z0-9_-]+" placeholder="Código">
        </div>
        <div class="col-md-auto">
            <button class="btn btn-outline-secondary">Aplicar</button>
        </div>
    </form>
    <p class="small text-muted mb-0 mt-2">El descuento es sobre los productos y no se combina con el 10% de efectivo.</p>
    @if($couponCode && ($couponQuote['error'] ?? null))
        <p class="text-danger small mb-0 mt-2">{{ $couponQuote['error'] }}</p>
    @endif
    @if($couponQuote['coupon'] ?? null)
        <form method="post" action="{{ route('cart.coupon.remove') }}" class="mt-2">
            @csrf
            @method('DELETE')
            <button class="btn btn-sm btn-outline-danger">Quitar {{ $couponQuote['coupon']->code }}</button>
        </form>
    @endif
</div>
<script>
document.querySelector('#coupon-code')?.form?.addEventListener('submit', (event) => {
    if (!event.target.querySelector('[name=code]').value.trim()) {
        event.preventDefault();
        alert('Ingresá un código de cupón.');
    }
});
</script>
