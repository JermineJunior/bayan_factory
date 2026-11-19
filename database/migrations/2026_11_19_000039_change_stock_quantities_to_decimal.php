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
        Schema::table('product_cards', function (Blueprint $table) {
            $table->decimal('quantity_in', 15, 4)->default(0)->change();
            $table->decimal('quantity_out', 15, 4)->default(0)->change();
            $table->decimal('balance', 15, 4)->default(0)->change();
        });

        Schema::table('product_stocks', function (Blueprint $table) {
            $table->decimal('quantity', 15, 4)->change();
        });

        Schema::table('stock_details', function (Blueprint $table) {
            $table->decimal('sader', 15, 4)->nullable()->change();
            $table->decimal('wared', 15, 4)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_cards', function (Blueprint $table) {
            $table->integer('quantity_in')->default(0)->change();
            $table->integer('quantity_out')->default(0)->change();
            $table->integer('balance')->default(0)->change();
        });

        Schema::table('product_stocks', function (Blueprint $table) {
            $table->integer('quantity')->change();
        });

        Schema::table('stock_details', function (Blueprint $table) {
            $table->decimal('sader', 15, 2)->nullable()->change();
            $table->decimal('wared', 15, 2)->nullable()->change();
        });
    }
};
