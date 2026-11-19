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
        Schema::create('sale_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('length_type', 10)->nullable();
            $table->integer('entag_ERF_id')->nullable();
            $table->boolean('entage_status')->nullable();
            $table->tinyInteger('sale_invoice_type')->nullable();
            $table->foreignId('customer_id')->nullable()->index('sale_invoices_customer_id_foreign');
            $table->string('recipient_name', 50)->nullable();
            $table->foreignId('representative_id')->nullable()->index('sale_invoices_representative_id_foreign');
            $table->foreignId('user_id')->nullable()->index('sale_invoices_user_id_foreign');
            $table->date('invoice_date');
            $table->date('booking_date')->nullable();
            $table->string('invoice_number')->index('sale_invoices_invoice_number_unique'); // Plain (non-unique) index in the original schema, despite its name
            $table->foreignId('stock_id')->index('sale_invoices_stock_id_foreign');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('sub_total_amount', 15, 2);
            $table->decimal('tax_amount', 15, 2);
            $table->tinyInteger('tax_status')->default(0);
            $table->decimal('discount_amount', 15, 2)->nullable()->default(0);
            $table->tinyInteger('status')->default(1);
            $table->decimal('cash_amount_total', 15, 2)->nullable();
            $table->decimal('bank_name', 15, 2)->nullable();
            $table->decimal('cash_name', 15, 2)->nullable();
            $table->decimal('bank_amount_total', 15, 2)->nullable();
            $table->bigInteger('process_no')->nullable();
            $table->decimal('deferend_amount', 15, 2)->nullable();
            $table->tinyInteger('invoice_status');
            $table->foreignId('branch_id')->nullable()->index('sale_invoices_branch_id_foreign');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_invoices');
    }
};
