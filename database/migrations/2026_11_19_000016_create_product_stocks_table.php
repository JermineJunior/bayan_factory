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
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->id()->from(2);
            $table->foreignId('product_id')->index('product_stocks_product_id_foreign');
            $table->foreignId('stock_id')->index('product_stocks_stock_id_foreign');
            $table->integer('quantity');
            $table->foreignId('unit_stock')->index('product_stocks_unit_stock_foreign');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_stocks');
    }
};
