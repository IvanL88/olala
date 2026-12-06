<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_screens_render(): void
    {
        $admin = User::factory()->create();
        Role::findOrCreate('admin');
        $admin->assignRole('admin');
        Category::query()->create(['name' => 'Ellas', 'slug' => 'ellas', 'sort_order' => 1]);

        $this->actingAs($admin)->get('/admin/productos')->assertOk();
        $this->actingAs($admin)->get('/admin/productos/crear')->assertOk();
    }

    public function test_admin_creates_publishes_and_soft_deletes_a_product(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        Role::findOrCreate('admin');
        $admin->assignRole('admin');
        $category = Category::query()->create([
            'name' => 'Ellas',
            'slug' => 'ellas',
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)->post('/admin/productos', [
            'name' => 'Entera Jazmín',
            'category_id' => $category->id,
            'sku' => 'M00263A',
            'transfer_price' => 10000,
            'list_price' => 13000,
            'save_as' => 'published',
            'is_featured' => 1,
            'material' => 'Lycra UV50+',
            'photos' => [UploadedFile::fake()->image('malla.jpg', 900, 900)],
            'simple_initial_qty' => 4,
            'simple_low_stock' => 2,
            'stock_note' => 'Ingreso inicial',
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'M00263A')->first();
        $this->assertNotNull($product);
        $this->assertTrue($product->is_published);
        $this->assertTrue($product->is_featured);
        $this->assertSame('Lycra UV50+', $product->material);
        $this->assertSame(4, $product->defaultStockItem->qty_on_hand);
        $this->assertDatabaseHas('stock_movements', [
            'stock_item_id' => $product->defaultStockItem->id,
            'type' => 'inbound',
            'quantity' => 4,
            'user_id' => $admin->id,
        ]);
        $this->assertNotNull($product->primaryImage);
        Storage::disk('public')->assertExists($product->primaryImage->path);

        $this->actingAs($admin)->put('/admin/productos/'.$product->id, [
            'name' => 'Entera Jazmín',
            'category_id' => $category->id,
            'sku' => 'M00263A',
            'transfer_price' => 10000,
            'list_price' => 13000,
            'save_as' => 'published',
            'simple_adjust_to' => 6,
            'simple_low_stock' => 2,
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame(6, $product->defaultStockItem->fresh()->qty_on_hand);
        $this->assertDatabaseHas('stock_movements', [
            'stock_item_id' => $product->defaultStockItem->id,
            'type' => 'adjustment',
            'quantity' => 2,
        ]);

        $this->actingAs($admin)->delete('/admin/productos/'.$product->id)->assertRedirect();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->get('/producto/'.$product->slug)->assertNotFound();
    }

    public function test_variant_stock_is_a_movement_and_duplicate_combos_are_rejected(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        Role::findOrCreate('admin');
        $admin->assignRole('admin');
        $category = Category::query()->create([
            'name' => 'Ellos',
            'slug' => 'ellos',
            'sort_order' => 2,
        ]);

        $payload = [
            'name' => 'Short baño',
            'category_id' => $category->id,
            'sku' => 'SHORT-1',
            'transfer_price' => 8000,
            'list_price' => 9000,
            'save_as' => 'draft',
            'photos' => [UploadedFile::fake()->image('short.jpg')],
            'variants' => [
                ['talle' => '6', 'color' => 'Azul', 'sku' => 'SHORT-1-6', 'is_active' => 1, 'initial_qty' => 3, 'low_stock_threshold' => 1],
                ['talle' => '6', 'color' => 'Azul', 'sku' => 'SHORT-1-6B', 'is_active' => 1, 'initial_qty' => 1, 'low_stock_threshold' => 1],
            ],
        ];

        $this->actingAs($admin)->post('/admin/productos', $payload)->assertSessionHasErrors('variants.1.talle');
        $this->assertDatabaseMissing('products', ['sku' => 'SHORT-1']);

        $payload['variants'][1] = ['talle' => '8', 'color' => 'Azul', 'sku' => 'SHORT-1-8', 'is_active' => 1, 'initial_qty' => 2, 'low_stock_threshold' => 1];
        $this->actingAs($admin)->post('/admin/productos', $payload)->assertRedirect();

        $product = Product::query()->where('sku', 'SHORT-1')->first();
        $this->assertTrue($product->has_variants);
        $this->assertSame(5, $product->availableQuantity());
        $this->assertSame(2, $product->variants()->count());
        $this->actingAs($admin)->get('/admin/productos/'.$product->id)->assertOk();
        $this->actingAs($admin)->get('/admin/productos/'.$product->id.'/editar')->assertOk();
    }
}
