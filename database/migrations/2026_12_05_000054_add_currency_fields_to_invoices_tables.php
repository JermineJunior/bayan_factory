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
        $tables = [
            'sale_invoices',
            'sale_invoice_returns',
            'purchase_invoices',
            'purchase_invoice_returns',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('base_currency_id')->nullable()->index();
                $table->unsignedBigInteger('currency_id')->nullable()->index();
                $table->decimal('exchange_rate', 18, 8)->default(1);
                $table->decimal('total_original', 15, 2)->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'sale_invoices',
            'sale_invoice_returns',
            'purchase_invoices',
            'purchase_invoice_returns',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn([
                    'base_currency_id',
                    'currency_id',
                    'exchange_rate',
                    'total_original',
                ]);
            });
        }
    }
};
