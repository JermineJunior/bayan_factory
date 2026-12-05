<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->date('date')->nullable();
        });

        Schema::table('revenues', function (Blueprint $table) {
            $table->date('date')->nullable();
        });

        DB::table('expenses')->whereNull('date')->update([
            'date' => DB::raw('DATE(created_at)'),
        ]);

        DB::table('revenues')->whereNull('date')->update([
            'date' => DB::raw('DATE(created_at)'),
        ]);

        Schema::table('expenses', function (Blueprint $table) {
            $table->date('date')->nullable(false)->change();
        });

        Schema::table('revenues', function (Blueprint $table) {
            $table->date('date')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn('date');
        });

        Schema::table('revenues', function (Blueprint $table) {
            $table->dropColumn('date');
        });
    }
};
