<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StorefrontUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_has_no_christmas_theme_and_promotes_three_installments(): void
    {
        $category = Category::query()->create([
            'name' => 'Ellas',
            'slug' => 'ellas',
            'kind' => 'primary',
            'sort_order' => 1,
        ]);
        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Entera Jazmín',
            'slug' => 'entera-jazmin',
            'transfer_price' => 30000,
            'list_price' => 36000,
            'is_published' => true,
            'is_featured' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('theme-christmas', false)
            ->assertSee('3 cuotas sin interés')
            ->assertSee('aria-label="Carrito de compras"', false)
            ->assertSee('aria-label="Escribir por WhatsApp"', false)
            ->assertSee('Accesorios')
            ->assertDontSee('Chalecos flotadores')
            ->assertDontSee('>Sets<', false);

        $this->get('/producto/entera-jazmin')
            ->assertOk()
            ->assertSee('3 cuotas sin interés de');
    }

    public function test_extra_category_and_search_find_the_product(): void
    {
        $ellas = Category::query()->create([
            'name' => 'Ellas',
            'slug' => 'ellas',
            'kind' => 'primary',
            'sort_order' => 1,
        ]);
        $swim = Category::query()->where('slug', 'natacion')->firstOrFail();
        $product = Product::query()->create([
            'category_id' => $ellas->id,
            'name' => 'Malla pileta',
            'slug' => 'malla-pileta',
            'description' => 'Para la pileta del club',
            'transfer_price' => 10000,
            'list_price' => 12000,
            'is_published' => true,
        ]);
        $product->extraCategories()->attach($swim->id);

        $this->get('/categoria/natacion')->assertOk()->assertSee('Malla pileta');
        $this->get('/categoria/ellas')->assertOk()->assertSee('Malla pileta');
        $this->followingRedirects()->get('/buscar?q=pileta')->assertOk()->assertSee('Malla pileta');
        $this->getJson('/buscar/sugerencias?q=malla')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Malla pileta']);
    }

    public function test_bahia_blanca_postal_code_is_to_coordinate_without_calling_correo(): void
    {
        Http::preventStrayRequests();

        $quote = app(ShippingService::class)->quote('B8000ABC', []);

        $this->assertSame(0.0, $quote['cost']);
        $this->assertSame('local', $quote['status']);
        $this->assertSame('A coordinar', $quote['label']);
        $this->assertSame('Envío a coordinar.', $quote['message']);
    }

    public function test_other_postal_codes_stay_unquoted_until_credentials_exist(): void
    {
        Http::preventStrayRequests();
        config([
            'correo.micorreo.user' => null,
            'correo.micorreo.password' => null,
            'correo.micorreo.customer_id' => null,
        ]);

        $quote = app(ShippingService::class)->quote('1000', []);

        $this->assertSame(0.0, $quote['cost']);
        $this->assertSame('consult', $quote['status']);
    }

    public function test_missing_package_does_not_call_correo(): void
    {
        Http::preventStrayRequests();
        config([
            'correo.micorreo.user' => 'user',
            'correo.micorreo.password' => 'secret',
            'correo.micorreo.customer_id' => 'cust',
        ]);
        $category = Category::query()->create(['name' => 'Ellas', 'slug' => 'ellas', 'kind' => 'primary']);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Sin medidas',
            'slug' => 'sin-medidas',
            'transfer_price' => 1000,
            'list_price' => 1200,
            'is_published' => true,
        ]);

        $quote = app(ShippingService::class)->quote('1000', [[
            'product' => $product,
            'variant' => null,
            'quantity' => 1,
        ]]);

        $this->assertSame('missing_package', $quote['status']);
        $this->assertSame(0.0, $quote['cost']);
    }

    public function test_quote_uses_the_micorreo_price(): void
    {
        config([
            'correo.micorreo.base_url' => 'https://correo.test/micorreo/v1',
            'correo.micorreo.user' => 'user',
            'correo.micorreo.password' => 'secret',
            'correo.micorreo.customer_id' => 'cust',
            'correo.micorreo.origin_postal_code' => '8000',
        ]);
        Http::fake([
            'https://correo.test/micorreo/v1/token' => Http::response(['token' => 'abc']),
            'https://correo.test/micorreo/v1/rates' => Http::response(['rates' => [
                ['price' => 4200],
                ['price' => 3100.5],
            ]]),
        ]);
        $category = Category::query()->create(['name' => 'Ellas', 'slug' => 'ellas', 'kind' => 'primary']);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Con medidas',
            'slug' => 'con-medidas',
            'transfer_price' => 1000,
            'list_price' => 1200,
            'is_published' => true,
            'weight_grams' => 200,
            'height_cm' => 5,
            'width_cm' => 20,
            'length_cm' => 25,
        ]);

        $quote = app(ShippingService::class)->quote('1900', [[
            'product' => $product,
            'variant' => null,
            'quantity' => 2,
        ]]);

        $this->assertSame('quoted', $quote['status']);
        $this->assertSame(3100.5, $quote['cost']);
        Http::assertSentCount(2);
    }

    public function test_admin_saves_weight_and_an_extra_category(): void
    {
        $admin = User::factory()->create();
        Role::findOrCreate('admin');
        $admin->assignRole('admin');
        $category = Category::query()->create(['name' => 'Ellas', 'slug' => 'ellas', 'kind' => 'primary']);
        $extra = Category::query()->where('slug', 'natacion')->firstOrFail();

        $this->actingAs($admin)->post('/admin/productos', [
            'name' => 'Conjunto Pam',
            'category_id' => $category->id,
            'extra_category_ids' => [$extra->id],
            'sku' => 'SET-PAM',
            'transfer_price' => 10000,
            'list_price' => 12000,
            'save_as' => 'draft',
            'weight_grams' => 180,
            'height_cm' => 4,
            'width_cm' => 18,
            'length_cm' => 24,
            'photos' => [UploadedFile::fake()->image('malla.jpg')],
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'SET-PAM')->first();
        $this->assertNotNull($product);
        $this->assertSame(180, (int) $product->weight_grams);
        $this->assertTrue($product->extraCategories->contains($extra));
    }

    public function test_catalog_filters_by_category_type_size_and_price(): void
    {
        $ellas = Category::query()->create(['name' => 'Ellas', 'slug' => 'ellas', 'kind' => 'primary', 'is_active' => true]);
        $ellos = Category::query()->create(['name' => 'Ellos', 'slug' => 'ellos', 'kind' => 'primary', 'is_active' => true]);
        $swim = Category::query()->where('slug', 'natacion')->firstOrFail();
        $cheap = Product::query()->create([
            'category_id' => $ellas->id,
            'name' => 'Remera baja',
            'slug' => 'remera-baja',
            'transfer_price' => 1000,
            'list_price' => 1200,
            'is_published' => true,
        ]);
        $expensive = Product::query()->create([
            'category_id' => $ellos->id,
            'name' => 'Campera alta',
            'slug' => 'campera-alta',
            'transfer_price' => 9000,
            'list_price' => 10800,
            'is_published' => true,
        ]);
        $expensive->extraCategories()->attach($swim->id);
        $attribute = Attribute::query()->create(['name' => 'Talle', 'slug' => 'talle', 'sort_order' => 1]);
        $size = AttributeValue::query()->create([
            'attribute_id' => $attribute->id,
            'value' => 'S',
            'slug' => 's',
            'sort_order' => 1,
        ]);
        $variant = ProductVariant::query()->create([
            'product_id' => $cheap->id,
            'sku' => 'REM-S',
            'is_active' => true,
        ]);
        $variant->attributeValues()->attach($size->id);

        $this->get('/catalogo')
            ->assertOk()
            ->assertSee('Remera baja')
            ->assertSee('Campera alta')
            ->assertSee('Accesorios')
            ->assertDontSee('Chalecos flotadores')
            ->assertDontSee('>Sets<', false);

        $this->get('/catalogo?categoria=ellas')->assertOk()->assertSee('Remera baja')->assertDontSee('Campera alta');
        $this->get('/catalogo?tipo=natacion')->assertOk()->assertSee('Campera alta')->assertDontSee('Remera baja');
        $this->get('/catalogo?talle=S')->assertOk()->assertSee('Remera baja')->assertDontSee('Campera alta');
        $this->get('/catalogo?min=5000')->assertOk()->assertSee('Campera alta')->assertDontSee('Remera baja');
        $this->get('/catalogo?orden=precio_asc')->assertOk()->assertSeeInOrder(['Remera baja', 'Campera alta']);
        $this->get('/catalogo?orden=precio_desc')->assertOk()->assertSeeInOrder(['Campera alta', 'Remera baja']);
        $this->get('/catalogo?categoria=ellas', ['X-Catalog' => '1'])
            ->assertOk()
            ->assertSee('Remera baja')
            ->assertDontSee('Guía de talles');
        $this->get('/categoria/accesorios')->assertOk();
        $this->get('/categoria/sets')->assertNotFound();
    }
}
