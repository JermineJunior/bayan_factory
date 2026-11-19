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
        Schema::create('purchase_invoices', function (Blueprint $table) {
            $table->id();
            $table->integer('entag_status_purchase')->nullable()->default(0);
            $table->foreignId('supplier_id')->nullable()->index('purchase_invoices_supplier_id_foreign');
            $table->foreignId('representative_id')->nullable()->index('purchase_invoices_representative_id_foreign');
            $table->foreignId('user_id')->nullable()->index('purchase_invoices_user_id_foreign');
            $table->date('invoice_date');
            $table->bigInteger('invoice_number')->unique();
            $table->foreignId('stock_id')->index('purchase_invoices_stock_id_foreign');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('total_cost', 10, 2)->nullable();
            $table->decimal('price_befor', 10, 2)->nullable();
            $table->decimal('price_after', 10, 2)->nullable();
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
            $table->decimal('deferend_amount', 15, 2)->nullable();
            $table->foreignId('branch_id')->index('purchase_invoices_branch_id_foreign');
            $table->tinyInteger('invoice_status');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_invoices');
    }
};
