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
        Schema::create('restrictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tree4_id')->index('restrictions_tree4_id_foreign');
            $table->bigInteger('tree4_code')->nullable();
            $table->decimal('madin', 18, 2);
            $table->decimal('dain', 18, 2);
            $table->date('date');
            $table->text('node')->nullable();
            $table->bigInteger('constant_number');
            $table->tinyInteger('type');
            $table->foreignId('sale_invoice_id')->nullable()->index('restrictions_sale_invoice_id_foreign');
            $table->foreignId('purchase_invoice_id')->nullable()->index('restrictions_purchase_invoice_id_foreign');
            $table->foreignId('sale_invoice_return_id')->nullable()->index('restrictions_sale_invoice_return_id_foreign');
            $table->foreignId('purchase_invoice_return_id')->nullable()->index('restrictions_purchase_invoice_return_id_foreign');
            $table->foreignId('expense_id')->nullable()->index('restrictions_expense_id_foreign');
            $table->foreignId('revenue_id')->nullable()->index('restrictions_revenue_id_foreign');
            $table->foreignId('user_id')->index('restrictions_user_id_foreign');
            $table->foreignId('branch_id')->index('restrictions_branch_id_foreign');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restrictions');
    }
};
