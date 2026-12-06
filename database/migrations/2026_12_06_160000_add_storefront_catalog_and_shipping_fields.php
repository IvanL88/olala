<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('kind')->default('primary')->after('parent_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('weight_grams')->nullable()->after('buyer_notes');
            $table->unsignedSmallInteger('height_cm')->nullable()->after('weight_grams');
            $table->unsignedSmallInteger('width_cm')->nullable()->after('height_cm');
            $table->unsignedSmallInteger('length_cm')->nullable()->after('width_cm');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedInteger('weight_grams')->nullable()->after('list_price');
            $table->unsignedSmallInteger('height_cm')->nullable()->after('weight_grams');
            $table->unsignedSmallInteger('width_cm')->nullable()->after('height_cm');
            $table->unsignedSmallInteger('length_cm')->nullable()->after('width_cm');
        });

        Schema::create('category_product', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_id', 'category_id']);
        });

        Schema::create('home_slides', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('image_path');
            $table->string('link_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('categories')->where('slug', 'ofertas')->update(['kind' => 'featured']);
        DB::table('categories')->whereIn('slug', ['ellas', 'ellos'])->update(['kind' => 'primary']);

        $now = now();
        $extras = [
            ['Natación', 'natacion', 'Mallas y accesorios de natación', 4],
            ['Deportivo', 'deportivo', 'Ropa deportiva para el agua y el juego', 5],
            ['Chalecos flotadores', 'chalecos-flotadores', 'Chalecos para el agua', 6],
            ['Accesorios', 'accesorios', 'Accesorios de playa y pileta', 7],
            ['Sets', 'sets', 'Conjuntos combinados', 8],
            ['SALE', 'sale', 'Precios especiales', 9],
        ];
        foreach ($extras as [$name, $slug, $description, $sort]) {
            if (DB::table('categories')->where('slug', $slug)->exists()) {
                continue;
            }
            DB::table('categories')->insert([
                'name' => $name,
                'slug' => $slug,
                'description' => $description,
                'kind' => 'extra',
                'sort_order' => $sort,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('home_slides');
        Schema::dropIfExists('category_product');
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn(['weight_grams', 'height_cm', 'width_cm', 'length_cm']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['weight_grams', 'height_cm', 'width_cm', 'length_cm']);
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
    }
};
