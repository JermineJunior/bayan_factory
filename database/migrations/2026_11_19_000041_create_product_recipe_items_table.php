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
        Schema::create('product_recipe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_recipe_id')->constrained('product_recipes')->cascadeOnDelete();
            $table->foreignId('raw_product_id')->index('product_recipe_items_raw_product_id_foreign');
            $table->foreignId('unit_id')->index('product_recipe_items_unit_id_foreign');
            $table->decimal('qty', 15, 4);
            $table->decimal('price_override', 15, 4)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_recipe_items');
    }
};
