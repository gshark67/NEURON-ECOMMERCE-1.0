<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_product_catalog', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained('products')->cascadeOnDelete();
            $table->unsignedBigInteger('category_id')->index();
            $table->string('category_name', 100);
            $table->string('category_slug', 120)->index();
            $table->string('sku', 60)->index();
            $table->string('name', 160);
            $table->string('slug', 180);
            $table->string('product_url', 255);
            $table->string('image_url', 255);
            $table->string('badge', 30)->nullable();
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('sale_price')->nullable();
            $table->unsignedBigInteger('effective_price')->index();
            $table->string('formatted_price', 40);
            $table->string('original_formatted_price', 40)->nullable();
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_available')->default(true)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedInteger('sold_count')->default(0);
            $table->string('short_description', 320);
            $table->text('specs_text')->nullable();
            $table->json('specs_json')->nullable();
            $table->text('keywords')->nullable();
            $table->text('use_cases')->nullable();
            $table->longText('search_blob');
            $table->timestamps();

            $table->index(['is_active', 'is_available', 'effective_price'], 'ai_catalog_active_avail_price_idx');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                'ALTER TABLE ai_product_catalog ADD FULLTEXT INDEX ai_catalog_fulltext_idx (name, short_description, keywords, specs_text, search_blob)'
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_product_catalog');
    }
};
