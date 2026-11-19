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
        Schema::create('sales_invoice_details_tests', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary(); // Not AUTO_INCREMENT in the original schema
            $table->foreignId('sale_invoice_detail_id')->nullable()->index('sales_invoice_details_tests_sale_invoice_detail_id_foreign');
            $table->foreignId('laboratory_tests_detail_id')->nullable()->index('sales_invoice_details_tests_laboratory_tests_detail_id_foreign');
            $table->string('default_result', 250)->nullable();
            $table->integer('product_id')->nullable();
            $table->boolean('checked')->nullable()->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_invoice_details_tests');
    }
};
