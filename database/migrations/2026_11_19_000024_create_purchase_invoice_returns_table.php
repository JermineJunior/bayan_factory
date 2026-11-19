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
        Schema::create('purchase_invoice_returns', function (Blueprint $table) {
            $table->id()->from(2);
            $table->foreignId('supplier_id')->nullable()->index('purchase_invoice_returns_supplier_id_foreign');
            $table->foreignId('user_id')->nullable()->index('purchase_invoice_returns_user_id_foreign');
            $table->date('invoice_date');
            $table->string('invoice_number');
            $table->foreignId('stock_id')->index('purchase_invoice_returns_stock_id_foreign');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('sub_total_amount', 15, 2);
            $table->decimal('tax_amount', 15, 2);
            $table->tinyInteger('tax_status')->default(0);
            $table->decimal('discount_amount', 15, 2)->nullable()->default(0);
            $table->tinyInteger('status')->default(1);
            $table->decimal('bank_name', 15, 2)->nullable();
            $table->decimal('cash_name', 15, 2)->nullable();
            $table->decimal('cash_amount_total', 15, 2)->nullable();
            $table->decimal('bank_amount_total', 15, 2)->nullable();
            $table->bigInteger('process_no')->nullable();
            $table->decimal('deferend_amount', 8, 2)->nullable();
            $table->foreignId('branch_id')->index('purchase_invoice_returns_branch_id_foreign');
            $table->tinyInteger('invoice_status');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_invoice_returns');
    }
};
