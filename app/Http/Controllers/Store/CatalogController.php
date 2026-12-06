<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Support\Money;
use App\Support\Sizes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $products = $this->query($filters)
            ->with('primaryImage', 'category')
            ->paginate(12)
            ->withQueryString();

        $data = [
            'products' => $products,
            'filters' => $filters,
            'chips' => $this->chips($request, $filters),
            'primaryCategories' => Category::query()->where('is_active', true)->where('kind', 'primary')->orderBy('sort_order')->get(),
            'typeCategories' => Category::query()->where('is_active', true)->where('kind', 'extra')->orderBy('sort_order')->get(),
            'sizes' => $this->sizes(),
            'sorts' => $this->sorts(),
        ];

        if ($request->header('X-Catalog') === '1') {
            return view('store.partials.catalog-results', $data);
        }

        return view('store.catalog', $data);
    }

    private function query(array $filters): Builder
    {
        $products = Product::published();

        if ($filters['q'] !== '') {
            $products->matchingTerm($filters['q']);
        }

        if ($filters['categoria'] !== []) {
            $products->whereHas('category', fn (Builder $query) => $query
                ->where('kind', 'primary')
                ->where('is_active', true)
                ->whereIn('slug', $filters['categoria']));
        }

        if ($filters['tipo'] !== []) {
            $products->whereHas('extraCategories', fn (Builder $query) => $query
                ->where('categories.kind', 'extra')
                ->where('categories.is_active', true)
                ->whereIn('categories.slug', $filters['tipo']));
        }

        if ($filters['talle'] !== []) {
            $products->whereHas('variants', function (Builder $variant) use ($filters) {
                $variant->where('is_active', true)
                    ->whereHas('attributeValues', function (Builder $value) use ($filters) {
                        $value->whereIn('value', $filters['talle'])
                            ->whereHas('attribute', fn (Builder $attribute) => $attribute->where('slug', 'talle'));
                    });
            });
        }

        if ($filters['min'] !== null) {
            $products->where('transfer_price', '>=', $filters['min']);
        }
        if ($filters['max'] !== null) {
            $products->where('transfer_price', '<=', $filters['max']);
        }

        return match ($filters['orden']) {
            'precio_asc' => $products->orderBy('transfer_price')->orderBy('name'),
            'precio_desc' => $products->orderByDesc('transfer_price')->orderBy('name'),
            'novedades' => $products->orderByDesc('is_new')->orderByDesc('created_at'),
            'destacados' => $products->orderByDesc('is_featured')->orderByDesc('created_at'),
            default => $products->orderByDesc('created_at'),
        };
    }

    private function filters(Request $request): array
    {
        $primary = Category::query()->where('is_active', true)->where('kind', 'primary')->pluck('slug')->all();
        $types = Category::query()->where('is_active', true)->where('kind', 'extra')->pluck('slug')->all();
        $sizes = $this->sizes();
        $term = trim($request->string('q')->toString());

        return [
            'q' => mb_strlen($term) >= 2 ? $term : '',
            'categoria' => array_values(array_intersect($this->list($request, 'categoria'), $primary)),
            'tipo' => array_values(array_intersect($this->list($request, 'tipo'), $types)),
            'talle' => array_values(array_intersect($this->list($request, 'talle'), $sizes)),
            'min' => $this->amount($request->input('min')),
            'max' => $this->amount($request->input('max')),
            'orden' => in_array($request->input('orden'), array_keys($this->sorts()), true) ? (string) $request->input('orden') : '',
        ];
    }

    private function chips(Request $request, array $filters): array
    {
        $chips = [];
        if ($filters['q'] !== '') {
            $chips[] = ['label' => 'Búsqueda: '.$filters['q'], 'url' => $this->without($request, 'q')];
        }
        foreach ($filters['categoria'] as $slug) {
            $name = Category::query()->where('slug', $slug)->value('name') ?: $slug;
            $chips[] = ['label' => $name, 'url' => $this->without($request, 'categoria', $slug)];
        }
        foreach ($filters['tipo'] as $slug) {
            $name = Category::query()->where('slug', $slug)->value('name') ?: $slug;
            $chips[] = ['label' => $name, 'url' => $this->without($request, 'tipo', $slug)];
        }
        foreach ($filters['talle'] as $size) {
            $chips[] = ['label' => 'Talle '.$size, 'url' => $this->without($request, 'talle', $size)];
        }
        if ($filters['min'] !== null) {
            $chips[] = ['label' => 'Desde '.Money::ar($filters['min']), 'url' => $this->without($request, 'min')];
        }
        if ($filters['max'] !== null) {
            $chips[] = ['label' => 'Hasta '.Money::ar($filters['max']), 'url' => $this->without($request, 'max')];
        }
        if ($filters['orden'] !== '') {
            $chips[] = ['label' => $this->sorts()[$filters['orden']], 'url' => $this->without($request, 'orden')];
        }

        return $chips;
    }

    private function without(Request $request, string $key, ?string $value = null): string
    {
        $query = $request->query();
        unset($query['page']);

        if ($value === null) {
            unset($query[$key]);
        } else {
            $current = array_values(array_filter(
                (array) ($query[$key] ?? []),
                fn ($item) => (string) $item !== $value
            ));
            if ($current === []) {
                unset($query[$key]);
            } else {
                $query[$key] = $current;
            }
        }

        return route('catalog.index', $query);
    }

    private function list(Request $request, string $key): array
    {
        return array_values(array_filter(array_map(
            fn ($value) => trim((string) $value),
            (array) $request->input($key, [])
        ), fn ($value) => $value !== ''));
    }

    private function amount(mixed $value): ?float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $amount = (float) $value;

        return $amount >= 0 ? $amount : null;
    }

    private function sizes(): array
    {
        $values = AttributeValue::query()
            ->whereHas('attribute', fn (Builder $query) => $query->where('slug', 'talle'))
            ->whereHas('variants', fn (Builder $query) => $query->where('is_active', true))
            ->pluck('value')
            ->all();

        return Sizes::sort($values);
    }

    private function sorts(): array
    {
        return [
            'precio_asc' => 'Precio: menor a mayor',
            'precio_desc' => 'Precio: mayor a menor',
            'novedades' => 'Novedades',
            'destacados' => 'Destacados',
        ];
    }
}
