<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku', 64)->nullable()->unique()->after('slug');
            $table->text('short_description')->nullable()->after('description');
            $table->string('brand', 120)->nullable()->after('short_description');
            $table->text('material')->nullable();
            $table->text('care_instructions')->nullable();
            $table->text('size_chart')->nullable();
            $table->string('season', 120)->nullable();
            $table->string('tags')->nullable();
            $table->text('buyer_notes')->nullable();
            $table->softDeletes();
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->foreignId('product_variant_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->string('thumb_path')->nullable()->after('path');
        });

        $taken = [];
        foreach (DB::table('product_variants')->pluck('sku') as $sku) {
            $taken[strtoupper((string) $sku)] = true;
        }

        foreach (DB::table('products')->select('id', 'slug')->whereNull('sku')->orderBy('id')->get() as $product) {
            $base = strtoupper((string) $product->slug);
            $candidate = $base !== '' ? $base : 'PROD-'.$product->id;
            $suffix = 2;
            while (isset($taken[$candidate])) {
                $candidate = $base.'-'.$suffix++;
            }
            DB::table('products')->where('id', $product->id)->update(['sku' => $candidate]);
            $taken[$candidate] = true;
        }
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_variant_id');
            $table->dropColumn('thumb_path');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropUnique(['sku']);
            $table->dropColumn([
                'sku', 'short_description', 'brand', 'material', 'care_instructions',
                'size_chart', 'season', 'tags', 'buyer_notes',
            ]);
        });
    }
};
