<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'restrictions',
            'expenses',
            'revenues',
            'sale_invoices',
            'sale_invoice_returns',
            'purchase_invoices',
            'purchase_invoice_returns',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->decimal('usd_rate', 18, 8)->nullable()->after('exchange_rate');
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'restrictions',
            'expenses',
            'revenues',
            'sale_invoices',
            'sale_invoice_returns',
            'purchase_invoices',
            'purchase_invoice_returns',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('usd_rate');
            });
        }
    }
};
