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
        Schema::create('product_units', function (Blueprint $table) {
            $table->id()->from(256);
            $table->foreignId('product_id')->index('product_units_product_id_foreign');
            $table->foreignId('unit_id')->index('product_units_unit_id_foreign');
            $table->decimal('price', 10, 2);
            $table->decimal('price_purchase', 10, 2);
            $table->integer('conversion_factor');
            $table->timestamps();
            $table->decimal('price_usd', 10, 2)->nullable();
            $table->decimal('price_purchase_usd', 10, 2)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_units');
    }
};
