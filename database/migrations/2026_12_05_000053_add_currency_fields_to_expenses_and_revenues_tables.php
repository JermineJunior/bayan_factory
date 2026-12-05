<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->unsignedBigInteger('base_currency_id')->nullable()->index();
            $table->unsignedBigInteger('currency_id')->nullable()->index();
            $table->decimal('exchange_rate', 18, 8)->default(1);
            $table->decimal('cash_original', 18, 2)->nullable();
            $table->decimal('bank_original', 18, 2)->nullable();
        });

        Schema::table('revenues', function (Blueprint $table) {
            $table->unsignedBigInteger('base_currency_id')->nullable()->index();
            $table->unsignedBigInteger('currency_id')->nullable()->index();
            $table->decimal('exchange_rate', 18, 8)->default(1);
            $table->decimal('cash_original', 18, 2)->nullable();
            $table->decimal('bank_original', 18, 2)->nullable();
        });

        $baseId = DB::table('currencies')->where('is_base', true)->value('id');

        if ($baseId !== null) {
            DB::table('expenses')->update([
                'base_currency_id' => $baseId,
                'currency_id' => $baseId,
                'exchange_rate' => 1,
                'cash_original' => DB::raw('cach_name'),
                'bank_original' => DB::raw('bank_name'),
            ]);

            DB::table('revenues')->update([
                'base_currency_id' => $baseId,
                'currency_id' => $baseId,
                'exchange_rate' => 1,
                'cash_original' => DB::raw('cach_name'),
                'bank_original' => DB::raw('bank_name'),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn([
                'base_currency_id',
                'currency_id',
                'exchange_rate',
                'cash_original',
                'bank_original',
            ]);
        });

        Schema::table('revenues', function (Blueprint $table) {
            $table->dropColumn([
                'base_currency_id',
                'currency_id',
                'exchange_rate',
                'cash_original',
                'bank_original',
            ]);
        });
    }
};
