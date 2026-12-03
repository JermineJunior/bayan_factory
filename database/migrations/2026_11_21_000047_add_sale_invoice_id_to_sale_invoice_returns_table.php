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
        Schema::table('sale_invoice_returns', function (Blueprint $table) {
            $table->unsignedBigInteger('sale_invoice_id')->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_invoice_returns', function (Blueprint $table) {
            $table->dropColumn('sale_invoice_id');
        });
    }
};
