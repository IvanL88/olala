<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Product;
use App\Services\PricingService;
use App\Services\ProductAdminService;
use App\Support\Sizes;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $sort = $request->string('sort')->toString();
        $direction = $request->string('dir')->toString();
        if ($sort === '' && $request->filled('orden')) {
            [$sort, $direction] = array_pad(explode('-', $request->string('orden')->toString(), 2), 2, 'desc');
        }
        $sort = $sort !== '' ? $sort : 'created_at';
        $direction = $direction === 'asc' ? 'asc' : 'desc';
        if (! in_array($sort, ['name', 'transfer_price', 'created_at'], true)) {
            $sort = 'created_at';
        }

        $products = Product::query()
            ->with(['category', 'primaryImage', 'stockItems'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', $term)->orWhere('sku', 'like', $term);
                });
            })
            ->when($request->filled('category'), fn ($query) => $query->where('category_id', $request->integer('category')))
            ->when($request->input('status') === 'published', fn ($query) => $query->where('is_published', true))
            ->when($request->input('status') === 'draft', fn ($query) => $query->where('is_published', false))
            ->when($request->boolean('out_of_stock'), function ($query) {
                $query->where(function ($outer) {
                    $outer->where(function ($simple) {
                        $simple->where('has_variants', false)
                            ->whereDoesntHave('stockItems', fn ($stock) => $stock->whereNull('product_variant_id')->whereRaw('qty_on_hand > qty_reserved'));
                    })->orWhere(function ($withVariants) {
                        $withVariants->where('has_variants', true)
                            ->whereDoesntHave('stockItems', fn ($stock) => $stock->whereNotNull('product_variant_id')->whereRaw('qty_on_hand > qty_reserved'));
                    });
                });
            })
            ->when($request->boolean('low_stock'), function ($query) {
                $query->whereHas('stockItems', function ($stock) {
                    $stock->whereRaw('(qty_on_hand - qty_reserved) > 0')
                        ->whereRaw('(qty_on_hand - qty_reserved) <= low_stock_threshold');
                });
            })
            ->orderBy($sort, $direction)
            ->paginate(20)
            ->withQueryString();

        $categories = Category::query()->where('kind', 'primary')->orderBy('sort_order')->get();
        $pendingSizes = $this->pendingLetterSizes();

        return view('admin.products.index', compact('products', 'categories', 'sort', 'direction', 'pendingSizes'));
    }

    public function create(PricingService $pricing)
    {
        return view('admin.products.form', $this->formData(null, $pricing));
    }

    public function store(Request $request, ProductAdminService $products)
    {
        $input = $this->validateProduct($request);
        $product = $products->save(null, $input, $request->file('photos', []) ?? [], $this->variantFiles($request));

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', $product->is_published ? 'Producto publicado.' : 'Borrador guardado.');
    }

    public function show(Product $product)
    {
        $product->load(['category', 'images', 'variants.attributeValues.attribute', 'variants.stockItem', 'variants.images', 'defaultStockItem']);

        return view('admin.products.show', compact('product'));
    }

    public function edit(Product $product, PricingService $pricing)
    {
        return view('admin.products.form', $this->formData($product, $pricing));
    }

    public function update(Request $request, Product $product, ProductAdminService $products)
    {
        $input = $this->validateProduct($request, $product);
        $products->save($product, $input, $request->file('photos', []) ?? [], $this->variantFiles($request));

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('success', 'Producto actualizado.');
    }

    public function duplicate(Product $product, ProductAdminService $products)
    {
        $copy = $products->duplicate($product);

        return redirect()
            ->route('admin.products.edit', $copy)
            ->with('success', 'Se creó una copia en borrador, con stock en cero.');
    }

    public function publish(Product $product, ProductAdminService $products)
    {
        $publish = ! $product->is_published;
        if ($publish) {
            $errors = $products->publishErrors($product);
            if ($errors) {
                return back()->with('error', implode(' ', $errors));
            }
        }
        $product->update(['is_published' => $publish]);

        return back()->with('success', $publish ? 'Producto publicado.' : 'Producto pasado a borrador.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Producto eliminado. Los pedidos y los movimientos de stock se conservan.');
    }

    /** @return array<string, mixed> */
    private function formData(?Product $product, PricingService $pricing): array
    {
        $product?->load([
            'images',
            'variants.attributeValues.attribute',
            'variants.stockItem',
            'variants.images',
            'defaultStockItem',
            'extraCategories',
        ]);

        return [
            'product' => $product,
            'categories' => Category::query()->where('is_active', true)->where('kind', 'primary')->orderBy('sort_order')->get(),
            'extraCategories' => Category::query()->where('is_active', true)->where('kind', 'extra')->orderBy('sort_order')->get(),
            'cashPercent' => $pricing->cashDiscountPercent(),
            'talleOptions' => Sizes::suggestions($this->attributeOptions('talle')),
            'colorOptions' => $this->attributeOptions('color'),
        ];
    }

    /** @return \Illuminate\Support\Collection<int, array{product: Product, sizes: list<string>}> */
    private function pendingLetterSizes()
    {
        return Product::query()
            ->with(['variants.attributeValues.attribute'])
            ->where('has_variants', true)
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) {
                $sizes = $product->variants
                    ->where('is_active', true)
                    ->flatMap->attributeValues
                    ->filter(fn ($value) => $value->attribute?->slug === 'talle' && ! Sizes::isNumeric((string) $value->value))
                    ->pluck('value')
                    ->unique()
                    ->values()
                    ->all();

                return $sizes === [] ? null : ['product' => $product, 'sizes' => $sizes];
            })
            ->filter()
            ->values();
    }

    /** @return list<string> */
    private function attributeOptions(string $slug): array
    {
        $attribute = Attribute::query()->where('slug', $slug)->first();

        return $attribute ? $attribute->values()->orderBy('sort_order')->pluck('value')->all() : [];
    }

    /** @return array<int, \Illuminate\Http\UploadedFile> */
    private function variantFiles(Request $request): array
    {
        $files = [];
        foreach ($request->file('variants', []) as $index => $row) {
            if (is_array($row) && isset($row['image'])) {
                $files[(int) $index] = $row['image'];
            }
        }

        return $files;
    }

    /** @return array<string, mixed> */
    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $validator = validator($request->all(), [
            'name' => 'required|string|max:125',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:10000',
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('kind', 'primary')->where('is_active', true)),
            ],
            'extra_category_ids' => 'nullable|array',
            'extra_category_ids.*' => [
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('kind', 'extra')->where('is_active', true)),
            ],
            'weight_grams' => 'nullable|integer|min:1|max:50000',
            'height_cm' => 'nullable|integer|min:1|max:200',
            'width_cm' => 'nullable|integer|min:1|max:200',
            'length_cm' => 'nullable|integer|min:1|max:200',
            'brand' => 'nullable|string|max:120',
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($product?->id)],
            'transfer_price' => 'required|numeric|min:0',
            'list_price' => 'required|numeric|min:0',
            'is_featured' => 'nullable|boolean',
            'save_as' => 'required|in:draft,published',
            'material' => 'nullable|string|max:5000',
            'care_instructions' => 'nullable|string|max:5000',
            'size_chart' => 'nullable|string|max:5000',
            'size_chart_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'delete_size_chart_image' => 'nullable|boolean',
            'season' => 'nullable|string|max:120',
            'tags' => 'nullable|string|max:125',
            'buyer_notes' => 'nullable|string|max:5000',
            'stock_note' => 'nullable|string|max:500',
            'photos' => 'nullable|array|max:8',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
            'delete_images' => 'nullable|array',
            'delete_images.*' => 'integer',
            'image_order' => 'nullable|array',
            'primary_image_id' => 'nullable|integer',
            'simple_initial_qty' => 'nullable|integer|min:0',
            'simple_adjust_to' => 'nullable|integer|min:0',
            'simple_low_stock' => 'nullable|integer|min:0',
            'variants' => 'nullable|array',
            'variants.*.id' => 'nullable|integer',
            'variants.*.talle' => 'nullable|string|max:40',
            'variants.*.color' => 'nullable|string|max:40',
            'variants.*.estampado' => 'nullable|string|max:40',
            'variants.*.sku' => 'nullable|string|max:64',
            'variants.*.is_active' => 'nullable|boolean',
            'variants.*.transfer_price' => 'nullable|numeric|min:0',
            'variants.*.list_price' => 'nullable|numeric|min:0',
            'variants.*.weight_grams' => 'nullable|integer|min:1|max:50000',
            'variants.*.height_cm' => 'nullable|integer|min:1|max:200',
            'variants.*.width_cm' => 'nullable|integer|min:1|max:200',
            'variants.*.length_cm' => 'nullable|integer|min:1|max:200',
            'variants.*.initial_qty' => 'nullable|integer|min:0',
            'variants.*.adjust_to' => 'nullable|integer|min:0',
            'variants.*.low_stock_threshold' => 'nullable|integer|min:0',
            'variants.*.image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'category_id.required' => 'Elegí una categoría.',
            'category_id.exists' => 'La categoría no es válida.',
            'sku.unique' => 'Ese SKU ya está usado.',
            'transfer_price.required' => 'El precio de transferencia es obligatorio.',
            'transfer_price.numeric' => 'El precio de transferencia tiene que ser un número.',
            'transfer_price.min' => 'El precio de transferencia no puede ser negativo.',
            'list_price.required' => 'El precio con tarjeta es obligatorio.',
            'list_price.numeric' => 'El precio con tarjeta tiene que ser un número.',
            'list_price.min' => 'El precio con tarjeta no puede ser negativo.',
            'size_chart_image.image' => 'La guía de talles tiene que ser una imagen jpg, png o webp.',
            'size_chart_image.mimes' => 'La guía de talles tiene que ser una imagen jpg, png o webp.',
            'size_chart_image.max' => 'La guía de talles puede pesar hasta 4 MB.',
            'size_chart_image.uploaded' => 'No se pudo subir la guía de talles. Revisá el tamaño del archivo.',
            'photos.*.image' => 'Cada archivo tiene que ser una imagen jpg, png o webp.',
            'photos.*.max' => 'Cada foto puede pesar hasta 4 MB.',
            'photos.max' => 'Podés subir hasta 8 fotos por vez.',
            'variants.*.image.image' => 'La foto de la variante tiene que ser jpg, png o webp.',
            'variants.*.image.max' => 'La foto de la variante puede pesar hasta 4 MB.',
            'variants.*.initial_qty.min' => 'El stock inicial no puede ser negativo.',
            'simple_initial_qty.min' => 'El stock inicial no puede ser negativo.',
        ]);

        $validator->after(function ($validator) use ($request, $product) {
            $rows = collect($request->input('variants', []))
                ->filter(fn ($row) => is_array($row) && $this->rowFilled($row))
                ->all();

            $skus = [];
            $combos = [];
            $active = 0;
            foreach ($rows as $index => $row) {
                $talle = trim((string) ($row['talle'] ?? ''));
                $sku = strtoupper(trim((string) ($row['sku'] ?? '')));
                if ($talle === '' || $sku === '') {
                    $validator->errors()->add("variants.$index.talle", 'Cada variante necesita talle y SKU.');
                }
                if ($sku !== '') {
                    if (isset($skus[$sku])) {
                        $validator->errors()->add("variants.$index.sku", 'Hay dos variantes con el mismo SKU.');
                    }
                    $skus[$sku] = true;
                    $productSku = strtoupper(trim((string) $request->input('sku')));
                    if ($productSku !== '' && $sku === $productSku) {
                        $validator->errors()->add("variants.$index.sku", 'El SKU de la variante tiene que ser distinto del SKU del producto.');
                    }
                }
                $combo = $talle.'|'.trim((string) ($row['color'] ?? '')).'|'.trim((string) ($row['estampado'] ?? ''));
                $combo = mb_strtolower($combo);
                if ($talle !== '' && isset($combos[$combo])) {
                    $validator->errors()->add("variants.$index.talle", 'Hay dos variantes con el mismo talle, color y estampado.');
                }
                $combos[$combo] = true;
                if (! empty($row['is_active'])) {
                    $active++;
                }
            }

            if ($request->input('save_as') !== 'published') {
                return;
            }

            if (trim((string) $request->input('sku')) === '') {
                $validator->errors()->add('sku', 'Para publicar, el SKU es obligatorio.');
            }

            $deleteIds = array_map('intval', $request->input('delete_images', []));
            $keptImages = $product ? $product->images()->whereNotIn('id', $deleteIds)->count() : 0;
            $newImages = count($request->file('photos') ?? []);
            if ($keptImages + $newImages < 1) {
                $validator->errors()->add('photos', 'Para publicar, cargá al menos una foto.');
            }

            if ($rows && $active < 1) {
                $validator->errors()->add('variants', 'Para publicar, dejá al menos una variante activa.');
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();
        $data['is_featured'] = $request->boolean('is_featured');

        return $data;
    }

    /** @param  array<string, mixed>  $row */
    private function rowFilled(array $row): bool
    {
        foreach (['talle', 'color', 'estampado', 'sku'] as $key) {
            if (trim((string) ($row[$key] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }
}
