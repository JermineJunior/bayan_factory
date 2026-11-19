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
        Schema::create('invoic_withdraw_stocks', function (Blueprint $table) {
            $table->comment('Invoice permission Withdraw Stock');
            $table->id()->from(16);
            $table->foreignId('sale_invoice_detail_id')->nullable()->constrained()->cascadeOnDelete();
            $table->bigInteger('customer_id')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('in', 15, 2)->nullable();
            $table->decimal('out', 15, 2)->nullable();
            $table->string('invoice_number');
            $table->date('invoice_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoic_withdraw_stocks');
    }
};
