<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductAdminService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductSizeGuideTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $admin = User::factory()->create();
        Role::findOrCreate('admin');
        $admin->assignRole('admin');
        $this->actingAs($admin);
        $this->category = Category::query()->create(['name' => 'Ellas', 'slug' => 'ellas', 'sort_order' => 1]);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'name' => 'Body Mery',
            'category_id' => $this->category->id,
            'sku' => 'MERY-1',
            'transfer_price' => 10000,
            'list_price' => 12000,
            'save_as' => 'published',
        ], $extra);
    }

    public function test_size_guide_belongs_to_product_and_can_be_replaced_duplicated_and_deleted(): void
    {
        $guide = UploadedFile::fake()->image('guia.png', 2200, 950);
        $original = file_get_contents($guide->getRealPath());

        $this->post('/admin/productos', $this->payload([
            'photos' => [UploadedFile::fake()->image('malla.jpg')],
            'size_chart_image' => $guide,
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $product = Product::where('sku', 'MERY-1')->firstOrFail();
        $first = $product->size_chart_image;
        $this->assertNotNull($first);
        $this->assertCount(1, $product->images);
        $this->assertSame($original, Storage::disk('public')->get($first));

        $this->get('/producto/'.$product->slug)->assertOk()->assertSee('id="product-size-guide"', false)->assertSee($first);
        $this->get('/admin/productos/'.$product->id.'/editar')->assertOk()->assertSee($first);
        $this->get('/admin/productos/'.$product->id)->assertOk()->assertSee($first);

        $this->put('/admin/productos/'.$product->id, $this->payload())->assertSessionHasNoErrors();
        $this->assertSame($first, $product->fresh()->size_chart_image);

        $copy = app(ProductAdminService::class)->duplicate($product->fresh());
        $this->assertNotNull($copy->size_chart_image);
        $this->assertNotSame($first, $copy->size_chart_image);

        $this->put('/admin/productos/'.$product->id, $this->payload([
            'size_chart_image' => UploadedFile::fake()->image('nueva.jpg', 1800, 800),
        ]))->assertSessionHasNoErrors();

        $second = $product->fresh()->size_chart_image;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
        Storage::disk('public')->assertExists($copy->size_chart_image);

        $this->put('/admin/productos/'.$product->id, $this->payload([
            'delete_size_chart_image' => 1,
        ]))->assertSessionHasNoErrors();

        $this->assertNull($product->fresh()->size_chart_image);
        Storage::disk('public')->assertMissing($second);
        Storage::disk('public')->assertExists($copy->size_chart_image);
        $this->get('/producto/'.$product->slug)->assertOk()->assertDontSee('id="product-size-guide"', false);
    }

    public function test_invalid_size_guide_is_rejected_and_failed_save_keeps_previous_guide(): void
    {
        $this->post('/admin/productos', $this->payload([
            'save_as' => 'draft',
            'size_chart_image' => UploadedFile::fake()->create('guia.pdf', 10, 'application/pdf'),
        ]))->assertSessionHasErrors('size_chart_image');

        $this->post('/admin/productos', $this->payload([
            'save_as' => 'draft',
            'size_chart_image' => UploadedFile::fake()->image('guia.png')->size(4097),
        ]))->assertSessionHasErrors('size_chart_image');

        $this->post('/admin/productos', $this->payload([
            'save_as' => 'draft',
            'size_chart_image' => UploadedFile::fake()->image('guia.png'),
        ]))->assertSessionHasNoErrors();

        $product = Product::where('sku', 'MERY-1')->firstOrFail();
        $first = $product->size_chart_image;

        try {
            app(ProductAdminService::class)->save($product, $this->payload([
                'save_as' => 'draft',
                'size_chart_image' => UploadedFile::fake()->image('nueva.png'),
                'variants' => [
                    ['talle' => '1', 'sku' => 'MERY-1', 'is_active' => 1],
                ],
            ]));
            $this->fail('Expected validation exception.');
        } catch (ValidationException $e) {
            $this->assertSame($first, $product->fresh()->size_chart_image);
            $this->assertSame([$first], Storage::disk('public')->allFiles());
        }
    }
}
