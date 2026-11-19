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
        Schema::create('purchase_return_details', function (Blueprint $table) {
            $table->id()->from(2);
            $table->foreignId('purchase_invoice_return_id')->index('purchase_return_details_purchase_invoice_return_id_foreign');
            $table->foreignId('product_id')->index('purchase_return_details_product_id_foreign');
            $table->foreignId('unit_id')->index('purchase_return_details_unit_id_foreign');
            $table->integer('qty');
            $table->integer('bounce')->default(0);
            $table->decimal('price', 15, 2);
            $table->decimal('row_sub_total', 15, 2);
            $table->timestamps();
            $table->date('expire_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_return_details');
    }
};
