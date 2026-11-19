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
        Schema::create('sale_invoice_details', function (Blueprint $table) {
            $table->id()->from(3602);
            $table->foreignId('sale_invoice_id')->index('sale_invoice_details_sale_invoice_id_foreign');
            $table->foreignId('product_id')->nullable()->index('sale_invoice_details_product_id_foreign');
            $table->foreignId('unit_id')->index('sale_invoice_details_unit_id_foreign');
            $table->decimal('qty', 10, 2);
            $table->integer('bounce')->default(0);
            $table->decimal('price', 15, 2);
            $table->decimal('patient_amount', 15, 2)->nullable()->default(0)->comment('تحمل المريض');
            $table->decimal('row_sub_total', 15, 2);
            $table->timestamps();
            $table->date('expire_date')->nullable();
            $table->char('comment', 200)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_invoice_details');
    }
};
