<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop old tables
        Schema::dropIfExists('scrape_logs');
        Schema::dropIfExists('products');

        // Recreate products table with new structure (one product, multiple stores)
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('category')->nullable();
            $table->enum('product_type', ['jacket', 'pants', 'shoes', 'accessories', 'other'])->default('other');
            $table->json('features')->nullable();
            $table->json('material')->nullable();
            $table->string('weight')->nullable();
            $table->boolean('is_waterproof')->default(false);
            $table->integer('waterproof_rating')->nullable();
            $table->string('country')->default('Lithuania');
            $table->timestamps();

            // Indexes
            $table->index('brand');
            $table->index('product_type');
            $table->index('is_waterproof');
        });

        // Create pivot table for product-store relationship
        Schema::create('product_store', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->foreignId('store_id')->constrained()->onDelete('cascade');
            $table->string('external_id')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('currency', 3)->default('EUR');
            $table->decimal('original_price', 10, 2)->nullable();
            $table->integer('discount_percentage')->nullable();
            $table->string('url');
            $table->string('image_url')->nullable();
            $table->json('sizes_available')->nullable();
            $table->json('colors_available')->nullable();
            $table->enum('availability', ['in_stock', 'out_of_stock', 'preorder', 'limited'])->default('in_stock');
            $table->string('delivery_info')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamp('scraped_at')->nullable();
            $table->timestamps();

            // Indexes
            $table->unique(['product_id', 'store_id', 'external_id']);
            $table->index('availability');
            $table->index('price');
        });

        // Recreate scrape_logs table
        Schema::create('scrape_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['started', 'success', 'failed'])->default('started');
            $table->integer('products_found')->default(0);
            $table->integer('products_created')->default(0);
            $table->integer('products_updated')->default(0);
            $table->text('error_message')->nullable();
            $table->integer('duration_seconds')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scrape_logs');
        Schema::dropIfExists('product_store');
        Schema::dropIfExists('products');

        // Restore old structure
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->onDelete('cascade');
            $table->string('external_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('currency', 3)->default('EUR');
            $table->decimal('original_price', 10, 2)->nullable();
            $table->string('url');
            $table->string('image_url')->nullable();
            $table->string('category')->nullable();
            $table->enum('product_type', ['jacket', 'pants', 'shoes', 'accessories', 'other'])->default('other');
            $table->boolean('is_waterproof')->default(false);
            $table->integer('waterproof_rating')->nullable();
            $table->json('sizes_available')->nullable();
            $table->json('colors_available')->nullable();
            $table->boolean('in_stock')->default(true);
            $table->json('raw_data')->nullable();
            $table->timestamp('scraped_at');
            $table->timestamps();

            $table->unique(['store_id', 'external_id']);
            $table->index('is_waterproof');
            $table->index('product_type');
            $table->index('in_stock');
        });

        Schema::create('scrape_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['started', 'success', 'failed'])->default('started');
            $table->integer('products_found')->default(0);
            $table->integer('products_created')->default(0);
            $table->integer('products_updated')->default(0);
            $table->text('error_message')->nullable();
            $table->integer('duration_seconds')->nullable();
            $table->timestamps();
        });
    }
};
