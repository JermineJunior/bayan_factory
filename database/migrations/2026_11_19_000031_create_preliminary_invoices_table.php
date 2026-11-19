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
        Schema::create('preliminary_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->index('preliminary_invoices_customer_id_foreign');
            $table->foreignId('representative_id')->nullable()->index('preliminary_invoices_representative_id_foreign');
            $table->date('invoice_date');
            $table->string('invoice_number');
            $table->foreignId('stock_id')->index('preliminary_invoices_stock_id_foreign');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('sub_total_amount', 15, 2);
            $table->decimal('tax_amount', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->foreignId('branch_id')->index('preliminary_invoices_branch_id_foreign');
            $table->timestamps();
            $table->tinyInteger('tax_status')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('preliminary_invoices');
    }
};
