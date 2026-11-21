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
        Schema::table('purchase_invoice_details', function (Blueprint $table) {
            $table->decimal('materials_cost', 15, 4)->nullable()->after('row_sub_total');
            $table->decimal('services_cost', 15, 4)->nullable()->after('materials_cost');
            $table->decimal('total_cost', 15, 4)->nullable()->after('services_cost');
            $table->decimal('unit_cost', 15, 4)->nullable()->after('total_cost');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_invoice_details', function (Blueprint $table) {
            $table->dropColumn(['materials_cost', 'services_cost', 'total_cost', 'unit_cost']);
        });
    }
};
