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
        Schema::create('stock_details', function (Blueprint $table) {
            $table->id()->from(7992);
            $table->string('length_type', 10)->nullable();
            $table->foreignId('product_id')->index('stock_details_product_id_foreign');
            $table->foreignId('user_id')->index('stock_details_user_id_foreign');
            $table->foreignId('unit_id')->index('stock_details_unit_id_foreign');
            $table->foreignId('stock_id')->index('stock_details_stock_id_foreign');
            $table->foreignId('sale_invoice_id')->nullable()->index('stock_details_sale_invoice_id_foreign');
            $table->foreignId('purchase_invoice_id')->nullable()->index('stock_details_purchase_invoice_id_foreign');
            $table->foreignId('purchase_invoice_return_id')->nullable()->index('stock_details_purchase_invoice_return_id_foreign');
            $table->foreignId('sale_invoice_return_id')->nullable()->index('stock_details_sale_invoice_return_id_foreign');
            $table->tinyInteger('type')->comment("1=مبيعات\r\n2=مشتريات\r\n11=صرف خام\r\n6=التحويل بين المخازن");
            $table->decimal('sader', 15, 2)->nullable();
            $table->decimal('wared', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_details');
    }
};
