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
        Schema::create('purchase_invoice_service_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_invoice_detail_id')->index('purchase_invoice_service_lines_detail_id_foreign');
            $table->foreignId('service_id')->index('purchase_invoice_service_lines_service_id_foreign');
            $table->string('service_name');
            $table->decimal('qty', 15, 4);
            $table->decimal('price', 15, 4);
            $table->decimal('total', 15, 4);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_invoice_service_lines');
    }
};
