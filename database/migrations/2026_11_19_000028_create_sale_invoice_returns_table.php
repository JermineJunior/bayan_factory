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
        Schema::create('sale_invoice_returns', function (Blueprint $table) {
            $table->id()->from(2);
            $table->foreignId('customer_id')->nullable()->index('sale_invoice_returns_customer_id_foreign');
            $table->foreignId('user_id')->nullable()->index('sale_invoice_returns_user_id_foreign');
            $table->foreignId('representative_id')->nullable()->index('sale_invoice_returns_representative_id_foreign');
            $table->date('invoice_date');
            $table->foreignId('stock_id')->index('sale_invoice_returns_stock_id_foreign');
            $table->string('invoice_number');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('sub_total_amount', 15, 2);
            $table->tinyInteger('tax_status')->default(0);
            $table->decimal('tax_amount', 15, 2);
            $table->decimal('cash_name', 15, 2)->nullable();
            $table->decimal('bank_name', 15, 2)->nullable();
            $table->decimal('discount_amount', 15, 2)->nullable()->default(0);
            $table->tinyInteger('status')->default(1);
            $table->decimal('cash_amount_total', 15, 2)->nullable();
            $table->decimal('bank_amount_total', 15, 2)->nullable();
            $table->bigInteger('process_no')->nullable();
            $table->decimal('deferend_amount', 18, 2)->nullable();
            $table->tinyInteger('invoice_status');
            $table->foreignId('branch_id')->index('sale_invoice_returns_branch_id_foreign');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_invoice_returns');
    }
};
