@extends('layouts.admin')
@section('title', $product ? 'Editar producto' : 'Nuevo producto')
@section('content')
<style>
.photo-sorter { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1rem; }
.photo-card { width: 160px; padding: 0.5rem; border: 1px solid #dee2e6; border-radius: 12px; background: #fff; cursor: grab; }
.photo-card img { width: 100%; height: 120px; object-fit: cover; border-radius: 8px; margin-bottom: 0.4rem; }
.photo-card-badge { display: none; font-size: 0.75rem; font-weight: 700; color: #1c2430; background: #accee1; border-radius: 999px; padding: 0.1rem 0.45rem; }
.photo-card.is-primary .photo-card-badge { display: inline-block; }
.photo-card.is-primary .photo-make-primary { display: none; }
.photo-card.is-dragging { opacity: 0.45; }
</style>
@php
    $featured = session()->hasOldInput() ? (bool) old('is_featured') : (bool) ($product->is_featured ?? false);
    $variantRows = old('variants');
    if ($variantRows === null && $product) {
        $variantRows = $product->variants->map(function ($variant) {
            $pick = fn ($slug) => $variant->attributeValues->first(fn ($item) => $item->attribute?->slug === $slug)?->value;
            return [
                'id' => $variant->id,
                'talle' => $pick('talle'),
                'color' => $pick('color'),
                'estampado' => $pick('estampado'),
                'sku' => $variant->sku,
                'is_active' => $variant->is_active ? 1 : 0,
                'transfer_price' => $variant->transfer_price,
                'list_price' => $variant->list_price,
                'weight_grams' => $variant->weight_grams,
                'height_cm' => $variant->height_cm,
                'width_cm' => $variant->width_cm,
                'length_cm' => $variant->length_cm,
                'low_stock_threshold' => $variant->stockItem?->low_stock_threshold ?? 3,
                'image_url' => $variant->images->first()?->thumbUrl(),
            ];
        })->all();
    }
    $variantRows = $variantRows ?: [[]];
    $simpleStock = $product?->defaultStockItem;
    $selectedExtras = session()->hasOldInput()
        ? array_map('intval', (array) old('extra_category_ids', []))
        : ($product?->extraCategories?->pluck('id')->map(fn ($id) => (int) $id)->all() ?? []);
@endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">{{ $product ? $product->name : 'Nuevo producto' }}</h1>
    <a href="{{ route('admin.products.index') }}">Volver al listado</a>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="post" enctype="multipart/form-data" action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}">
    @csrf
    @if($product) @method('PUT') @endif

    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-general" type="button">Información general</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-photos" type="button">Fotografías</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-prices" type="button">Precios</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-variants" type="button">Talles y variantes</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-stock" type="button">Stock</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-extra" type="button">Información adicional</button></li>
    </ul>

    <div class="tab-content border border-top-0 bg-white p-4 shadow-sm">
        <div class="tab-pane fade show active" id="tab-general">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Nombre</label>
                    <input name="name" value="{{ old('name', $product->name ?? '') }}" class="form-control" required maxlength="125">
                    @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Categoría</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Elegir</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                @if(($extraCategories ?? collect())->isNotEmpty())
                    <div class="col-12">
                        <span class="form-label d-block">También en</span>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach($extraCategories as $extra)
                                <label class="form-check">
                                    <input class="form-check-input" type="checkbox" name="extra_category_ids[]" value="{{ $extra->id }}" @checked(in_array($extra->id, $selectedExtras, true))>
                                    <span class="form-check-label">{{ $extra->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="col-md-6">
                    <label class="form-label">Descripción corta</label>
                    <input name="short_description" value="{{ old('short_description', $product->short_description ?? '') }}" class="form-control" maxlength="500">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Marca</label>
                    <input name="brand" value="{{ old('brand', $product->brand ?? '') }}" class="form-control" maxlength="120">
                </div>
                <div class="col-md-3">
                    <label class="form-label">SKU</label>
                    <input name="sku" value="{{ old('sku', $product->sku ?? '') }}" class="form-control" maxlength="64">
                    @error('sku')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Descripción completa</label>
                    <textarea name="description" class="form-control" rows="5">{{ old('description', $product->description ?? '') }}</textarea>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is-featured" @checked($featured)>
                        <label class="form-check-label" for="is-featured">Producto destacado (entra en Ofertas)</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-photos">
            @php
                $photoImages = $product?->images ?? collect();
                if (is_array(old('image_order'))) {
                    $savedOrder = old('image_order');
                    $photoImages = $photoImages->sortBy(fn ($image) => (int) ($savedOrder[$image->id] ?? $image->sort_order))->values();
                }
                $primaryId = (int) old('primary_image_id', $photoImages->firstWhere('is_primary', true)?->id ?? $photoImages->first()?->id ?? 0);
            @endphp
            @if($photoImages->isNotEmpty())
                <p class="small text-muted">Arrastrá las fotos para ordenarlas. La primera es la principal de la tienda. Las fotos nuevas se agregan al final al guardar.</p>
                <div id="photo-sorter" class="photo-sorter">
                    @foreach($photoImages as $image)
                        <article class="photo-card" draggable="true" data-id="{{ $image->id }}">
                            <img src="{{ $image->thumbUrl() }}" alt="">
                            <span class="photo-card-badge">Principal</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary photo-make-primary">Hacer principal</button>
                            <label class="form-check small mb-0">
                                <input class="form-check-input" type="checkbox" name="delete_images[]" value="{{ $image->id }}">
                                Eliminar
                            </label>
                            <input type="hidden" name="image_order[{{ $image->id }}]" value="{{ $loop->index }}">
                        </article>
                    @endforeach
                </div>
                <input type="hidden" name="primary_image_id" id="primary-image-id" value="{{ $primaryId }}">
            @endif
            <label class="form-label">Agregar fotos</label>
            <input id="photos" type="file" name="photos[]" class="form-control" accept="image/jpeg,image/png,image/webp" multiple>
            <div class="form-text">JPG, PNG o WebP. Hasta 4 MB por foto. Si el producto no tiene fotos, la primera nueva queda como principal.</div>
            @error('photos')<div class="text-danger small">{{ $message }}</div>@enderror
            <div id="photo-preview" class="d-flex gap-2 flex-wrap mt-3"></div>
        </div>

        <div class="tab-pane fade" id="tab-prices">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Precio de transferencia</label>
                    <input type="number" step="0.01" min="0" name="transfer_price" value="{{ old('transfer_price', $product->transfer_price ?? '') }}" class="form-control" required>
                    @error('transfer_price')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Precio con tarjeta (3 cuotas)</label>
                    <input type="number" step="0.01" min="0" name="list_price" value="{{ old('list_price', $product->list_price ?? '') }}" class="form-control" required>
                    @error('list_price')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Efectivo @if($cashPercent > 0)({{ rtrim(rtrim(number_format($cashPercent, 2, ',', ''), '0'), ',') }}% menos)@else(igual que transferencia)@endif</label>
                    <input id="cash-preview" class="form-control" value="" readonly>
                </div>
            </div>
            <p class="small text-muted mt-3 mb-0">El efectivo se calcula solo y no se guarda. El precio con tarjeta se carga aparte.</p>
        </div>

        <div class="tab-pane fade" id="tab-variants">
            <p class="small text-muted">Dejá la fila vacía si el producto no tiene talles. Cada combinación de talle, color y estampado va una sola vez, con su propio SKU.</p>
            @error('variants')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            <div id="variant-list">
                @foreach($variantRows as $index => $row)
                    @include('admin.products.variant-row', ['index' => $index, 'row' => $row, 'product' => $product])
                @endforeach
            </div>
            <button type="button" class="btn btn-outline-secondary" id="add-variant">Agregar variante</button>
            <datalist id="talle-options">
                @foreach($talleOptions as $option)<option value="{{ $option }}"></option>@endforeach
            </datalist>
            <datalist id="color-options">
                @foreach($colorOptions as $option)<option value="{{ $option }}"></option>@endforeach
            </datalist>
            <template id="variant-template">
                @include('admin.products.variant-row', ['index' => '__INDEX__', 'row' => [], 'product' => $product])
            </template>
        </div>

        <div class="tab-pane fade" id="tab-stock">
            @unless($product?->has_variants)
                <p class="small text-muted">Si completás variantes, el stock se toma de cada talle y el número de esta pestaña no se usa.</p>
            @endunless
            @if($product?->has_variants)
                <p>Este producto tiene variantes. El stock se carga en cada talle, en la pestaña anterior. Acá solo podés dejar una nota para el movimiento.</p>
            @else
                @if($simpleStock)
                    <p>Físico {{ $simpleStock->qty_on_hand }} · Reservado {{ $simpleStock->qty_reserved }} · Disponible {{ $simpleStock->available() }}</p>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Nuevo stock físico</label>
                        <input type="number" min="0" name="simple_adjust_to" value="{{ old('simple_adjust_to') }}" class="form-control" placeholder="Vacío: no cambia">
                        @error('simple_adjust_to')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                @else
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Stock inicial</label>
                        <input type="number" min="0" name="simple_initial_qty" value="{{ old('simple_initial_qty', 0) }}" class="form-control">
                        @error('simple_initial_qty')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                @endif
                <div class="col-md-4 mb-3">
                    <label class="form-label">Stock mínimo para alerta</label>
                    <input type="number" min="0" name="simple_low_stock" value="{{ old('simple_low_stock', $simpleStock->low_stock_threshold ?? 3) }}" class="form-control">
                </div>
            @endif
            <div class="col-md-8">
                <label class="form-label">Observación del movimiento</label>
                <input name="stock_note" value="{{ old('stock_note') }}" class="form-control" maxlength="500" placeholder="Opcional. Se guarda si hay un ingreso o un ajuste.">
            </div>
            <p class="small text-muted mt-3 mb-0">Cambiar el número de stock genera un movimiento. No se edita el historial.</p>
        </div>

        <div class="tab-pane fade" id="tab-extra">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Material</label>
                    <textarea name="material" class="form-control" rows="3">{{ old('material', $product->material ?? '') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Cuidado</label>
                    <textarea name="care_instructions" class="form-control" rows="3">{{ old('care_instructions', $product->care_instructions ?? '') }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="size-chart-image">Imagen de la guía de talles</label>
                    <img id="size-chart-preview" @if($product?->size_chart_image) src="{{ $product->sizeChartImageUrl() }}" @else hidden @endif alt="Vista previa de la guía de talles" class="mb-2 rounded border bg-white" style="display:{{ $product?->size_chart_image ? 'block' : 'none' }};width:100%;height:auto;object-fit:contain">
                    <input id="size-chart-image" type="file" name="size_chart_image" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">Una imagen con todas las medidas de este producto. Se mostrará completa debajo de la información del producto. JPG, PNG o WebP, hasta 4 MB. Subí otra imagen para reemplazar la actual.</div>
                    @error('size_chart_image')<div class="text-danger small">{{ $message }}</div>@enderror
                    @if($product?->size_chart_image)
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="delete_size_chart_image" value="1" id="delete-size-chart-image" @checked(old('delete_size_chart_image'))>
                            <label class="form-check-label" for="delete-size-chart-image">Eliminar guía de talles</label>
                        </div>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tabla de talles</label>
                    <textarea name="size_chart" class="form-control" rows="4">{{ old('size_chart', $product->size_chart ?? '') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nota para el comprador</label>
                    <textarea name="buyer_notes" class="form-control" rows="4">{{ old('buyer_notes', $product->buyer_notes ?? '') }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Temporada</label>
                    <input name="season" value="{{ old('season', $product->season ?? '') }}" class="form-control" maxlength="120">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Etiquetas</label>
                    <input name="tags" value="{{ old('tags', $product->tags ?? '') }}" class="form-control" maxlength="125" placeholder="Separadas por coma">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Peso (g)</label>
                    <input type="number" min="1" max="50000" name="weight_grams" value="{{ old('weight_grams', $product->weight_grams ?? '') }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Alto (cm)</label>
                    <input type="number" min="1" max="200" name="height_cm" value="{{ old('height_cm', $product->height_cm ?? '') }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Ancho (cm)</label>
                    <input type="number" min="1" max="200" name="width_cm" value="{{ old('width_cm', $product->width_cm ?? '') }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Largo (cm)</label>
                    <input type="number" min="1" max="200" name="length_cm" value="{{ old('length_cm', $product->length_cm ?? '') }}" class="form-control">
                </div>
                <p class="small text-muted mb-0">El peso y las medidas no se muestran en la tienda. Si la variante los deja vacíos, se usan estos. Sirven para cotizar el envío.</p>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-4">
        <button class="btn btn-primary" id="save-published" name="save_as" value="published">Guardar producto</button>
        <button class="btn btn-outline-secondary" name="save_as" value="draft">Guardar como borrador</button>
        <a class="btn btn-link" href="{{ route('admin.products.index') }}">Cancelar</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
const cashPercent = {{ (float) $cashPercent }};
const transferInput = document.querySelector('[name=transfer_price]');
const cashPreview = document.getElementById('cash-preview');
const formatMoney = (amount) => new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(amount);
const paintCash = () => {
    const transfer = parseFloat(transferInput.value || '0');
    cashPreview.value = formatMoney(transfer * (1 - cashPercent / 100));
};
transferInput.addEventListener('input', paintCash);
paintCash();

(() => {
    const list = document.getElementById('photo-sorter');
    const primary = document.getElementById('primary-image-id');
    if (!list || !primary) return;
    let dragging = null;
    const paint = () => {
        const cards = [...list.querySelectorAll('.photo-card')];
        cards.forEach((card, index) => {
            card.querySelector('[name^="image_order"]').value = String(index);
            card.classList.toggle('is-primary', index === 0);
        });
        primary.value = cards[0]?.dataset.id || '';
    };
    list.addEventListener('dragstart', (event) => {
        dragging = event.target.closest('.photo-card');
        if (!dragging || event.target.closest('button, label, input')) {
            event.preventDefault();
            dragging = null;
            return;
        }
        dragging.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', dragging.dataset.id);
    });
    list.addEventListener('dragover', (event) => {
        event.preventDefault();
        const over = event.target.closest('.photo-card');
        if (!dragging || !over || over === dragging) return;
        const box = over.getBoundingClientRect();
        const dx = Math.abs(event.clientX - (box.left + box.width / 2));
        const dy = Math.abs(event.clientY - (box.top + box.height / 2));
        const after = dy > dx
            ? event.clientY > box.top + box.height / 2
            : event.clientX > box.left + box.width / 2;
        list.insertBefore(dragging, after ? over.nextSibling : over);
        paint();
    });
    list.addEventListener('drop', (event) => event.preventDefault());
    list.addEventListener('dragend', () => {
        dragging?.classList.remove('is-dragging');
        dragging = null;
        paint();
    });
    list.addEventListener('click', (event) => {
        const button = event.target.closest('.photo-make-primary');
        if (!button) return;
        const card = button.closest('.photo-card');
        list.prepend(card);
        paint();
    });
    paint();
})();

document.getElementById('photos')?.addEventListener('change', (event) => {
    const box = document.getElementById('photo-preview');
    box.innerHTML = '';
    [...event.target.files].forEach((file) => {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = '';
        img.className = 'rounded';
        img.style.cssText = 'width:72px;height:72px;object-fit:cover';
        box.appendChild(img);
    });
});

(() => {
    const input = document.getElementById('size-chart-image');
    const preview = document.getElementById('size-chart-preview');
    const remove = document.getElementById('delete-size-chart-image');
    const original = preview.getAttribute('src');
    let objectUrl = null;

    const render = () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        const file = input.files[0];
        if (file) objectUrl = URL.createObjectURL(file);
        const src = objectUrl || (remove?.checked ? null : original);
        if (src) preview.src = src;
        else preview.removeAttribute('src');
        preview.hidden = !src;
        preview.style.display = src ? 'block' : 'none';
    };

    input.addEventListener('change', () => {
        if (input.files[0] && remove) remove.checked = false;
        render();
    });
    remove?.addEventListener('change', () => {
        if (remove.checked) input.value = '';
        render();
    });
    render();
})();

document.getElementById('add-variant')?.addEventListener('click', () => {
    const list = document.getElementById('variant-list');
    const html = document.getElementById('variant-template').innerHTML.replaceAll('__INDEX__', String(Date.now()));
    list.insertAdjacentHTML('beforeend', html);
});

document.getElementById('save-published')?.addEventListener('click', (event) => {
    const sku = document.querySelector('[name=sku]').value.trim();
    if (!sku) {
        event.preventDefault();
        alert('Para publicar, el SKU es obligatorio.');
        document.querySelector('[data-bs-target="#tab-general"]').click();
    }
});
</script>
@endpush
