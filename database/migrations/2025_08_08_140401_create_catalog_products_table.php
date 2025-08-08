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
        Schema::create('catalog_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->onDelete('cascade');
            $table->string('product_id')->nullable(); // WhatsApp product ID
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('currency', 3)->default('NGN');
            $table->string('image_url')->nullable(); // Original image URL
            $table->string('image_path')->nullable(); // Local storage path
            $table->json('images')->nullable(); // All product images
            $table->string('category')->nullable();
            $table->string('retailer_id')->nullable();
            $table->string('url')->nullable(); // Product URL
            $table->boolean('is_hidden')->default(false);
            $table->boolean('is_available')->default(true);
            $table->json('metadata')->nullable(); // Additional product data
            $table->timestamps();

            // Add indexes for better performance
            $table->index(['participant_id', 'product_id']);
            $table->index('is_available');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catalog_products');
    }
};
