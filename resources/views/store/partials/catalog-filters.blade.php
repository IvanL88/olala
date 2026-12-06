<form class="catalog-form" method="get" action="{{ route('catalog.index') }}">
    @if($filters['q'] !== '')
        <input type="hidden" name="q" value="{{ $filters['q'] }}">
    @endif

    <fieldset class="catalog-fieldset">
        <legend>Categoría</legend>
        @foreach($primaryCategories as $category)
            <label class="catalog-check">
                <input type="checkbox" name="categoria[]" value="{{ $category->slug }}" @checked(in_array($category->slug, $filters['categoria'], true))>
                <span>{{ $category->name }}</span>
            </label>
        @endforeach
    </fieldset>

    <fieldset class="catalog-fieldset">
        <legend>Tipo de prenda</legend>
        @foreach($typeCategories as $category)
            <label class="catalog-check">
                <input type="checkbox" name="tipo[]" value="{{ $category->slug }}" @checked(in_array($category->slug, $filters['tipo'], true))>
                <span>{{ $category->name }}</span>
            </label>
        @endforeach
    </fieldset>

    @if($sizes !== [])
        <fieldset class="catalog-fieldset">
            <legend>Talle</legend>
            @foreach($sizes as $size)
                <label class="catalog-check">
                    <input type="checkbox" name="talle[]" value="{{ $size }}" @checked(in_array($size, $filters['talle'], true))>
                    <span>{{ $size }}</span>
                </label>
            @endforeach
        </fieldset>
    @endif

    <fieldset class="catalog-fieldset">
        <legend>Precio de transferencia</legend>
        <div class="catalog-price">
            <input type="number" name="min" min="0" step="1" inputmode="numeric" placeholder="Mínimo" value="{{ $filters['min'] }}" aria-label="Precio mínimo">
            <input type="number" name="max" min="0" step="1" inputmode="numeric" placeholder="Máximo" value="{{ $filters['max'] }}" aria-label="Precio máximo">
        </div>
    </fieldset>

    <label class="catalog-sort">
        <span>Ordenar</span>
        <select name="orden">
            <option value="">Más recientes</option>
            @foreach($sorts as $value => $label)
                <option value="{{ $value }}" @selected($filters['orden'] === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>

    <button type="submit" class="btn btn-sm catalog-apply">Aplicar</button>
</form>
