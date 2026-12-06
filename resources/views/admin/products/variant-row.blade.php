@php
    $row = $row ?? [];
    $stock = null;
    if ($product && ! empty($row['id'])) {
        $stock = $product->variants->firstWhere('id', (int) $row['id'])?->stockItem;
    }
    $imageUrl = $row['image_url'] ?? null;
    if (! $imageUrl && $product && ! empty($row['id'])) {
        $imageUrl = $product->variants->firstWhere('id', (int) $row['id'])?->images->first()?->thumbUrl();
    }
@endphp
<div class="border rounded p-3 mb-3 variant-row">
    @if(! empty($row['id']))
        <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $row['id'] }}">
    @endif
    <div class="row g-2">
        <div class="col-md-3">
            <label class="form-label">Talle</label>
            <input name="variants[{{ $index }}][talle]" value="{{ $row['talle'] ?? '' }}" class="form-control" list="talle-options" maxlength="40">
            @error('variants.'.$index.'.talle')<div class="text-danger small">{{ $message }}</div>@enderror
            @if(! empty($row['talle']) && ! \App\Support\Sizes::isNumeric((string) $row['talle']))
                <div class="text-warning small">Talle en letras. Cargá el número que corresponde. No hay equivalencia automática.</div>
            @endif
        </div>
        <div class="col-md-3">
            <label class="form-label">Color</label>
            <input name="variants[{{ $index }}][color]" value="{{ $row['color'] ?? '' }}" class="form-control" list="color-options" maxlength="40">
        </div>
        <div class="col-md-3">
            <label class="form-label">Estampado</label>
            <input name="variants[{{ $index }}][estampado]" value="{{ $row['estampado'] ?? '' }}" class="form-control" maxlength="40">
        </div>
        <div class="col-md-3">
            <label class="form-label">SKU</label>
            <input name="variants[{{ $index }}][sku]" value="{{ $row['sku'] ?? '' }}" class="form-control" maxlength="64">
            @error('variants.'.$index.'.sku')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-3">
            <label class="form-label">Transferencia propia</label>
            <input type="number" step="0.01" min="0" name="variants[{{ $index }}][transfer_price]" value="{{ $row['transfer_price'] ?? '' }}" class="form-control" placeholder="Usa la del producto">
        </div>
        <div class="col-md-3">
            <label class="form-label">Precio con tarjeta propio</label>
            <input type="number" step="0.01" min="0" name="variants[{{ $index }}][list_price]" value="{{ $row['list_price'] ?? '' }}" class="form-control" placeholder="Usa la del producto">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">Peso (g)</label>
            <input type="number" min="1" name="variants[{{ $index }}][weight_grams]" value="{{ $row['weight_grams'] ?? '' }}" class="form-control" placeholder="Del producto">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">Alto (cm)</label>
            <input type="number" min="1" name="variants[{{ $index }}][height_cm]" value="{{ $row['height_cm'] ?? '' }}" class="form-control" placeholder="Del producto">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">Ancho (cm)</label>
            <input type="number" min="1" name="variants[{{ $index }}][width_cm]" value="{{ $row['width_cm'] ?? '' }}" class="form-control" placeholder="Del producto">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">Largo (cm)</label>
            <input type="number" min="1" name="variants[{{ $index }}][length_cm]" value="{{ $row['length_cm'] ?? '' }}" class="form-control" placeholder="Del producto">
        </div>
        <div class="col-md-2">
            <label class="form-label">Activa</label>
            <select name="variants[{{ $index }}][is_active]" class="form-select">
                <option value="1" @selected((string) ($row['is_active'] ?? '1') === '1' || ($row['is_active'] ?? null) === true)>Sí</option>
                <option value="0" @selected((string) ($row['is_active'] ?? '1') === '0' || ($row['is_active'] ?? null) === false)>No</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Mínimo</label>
            <input type="number" min="0" name="variants[{{ $index }}][low_stock_threshold]" value="{{ $row['low_stock_threshold'] ?? $stock?->low_stock_threshold ?? 3 }}" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label">Foto</label>
            <input type="file" name="variants[{{ $index }}][image]" accept="image/jpeg,image/png,image/webp" class="form-control">
            @if($imageUrl)
                <img src="{{ $imageUrl }}" alt="" class="rounded mt-1" width="48" height="48" style="object-fit:cover">
            @endif
        </div>
        <div class="col-12 small text-muted">
            @if($stock)
                Físico {{ $stock->qty_on_hand }} · Reservado {{ $stock->qty_reserved }} · Disponible {{ $stock->available() }}
            @else
                Todavía no tiene stock cargado.
            @endif
        </div>
        @if($stock)
            <div class="col-md-3">
                <label class="form-label">Nuevo stock físico</label>
                <input type="number" min="0" name="variants[{{ $index }}][adjust_to]" value="{{ $row['adjust_to'] ?? '' }}" class="form-control" placeholder="Vacío: no cambia">
            </div>
        @else
            <div class="col-md-3">
                <label class="form-label">Stock inicial</label>
                <input type="number" min="0" name="variants[{{ $index }}][initial_qty]" value="{{ $row['initial_qty'] ?? 0 }}" class="form-control">
            </div>
        @endif
    </div>
</div>
