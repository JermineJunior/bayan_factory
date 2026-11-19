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
        Schema::create('transform_details', function (Blueprint $table) {
            $table->id()->from(8);
            $table->foreignId('product_id')->index('transform_details_product_id_foreign');
            $table->foreignId('stock_id_from')->index('transform_details_stock_id_from_foreign');
            $table->foreignId('stock_id_to')->index('transform_details_stock_id_to_foreign');
            $table->unsignedInteger('quantity');
            $table->foreignId('unit_id')->index('transform_details_unit_id_foreign');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transform_details');
    }
};
