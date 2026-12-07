<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'tree4_id')) {
                $table->unsignedBigInteger('tree4_id')->nullable()->after('status')->index();
            }
            if (!Schema::hasColumn('customers', 'representative_id')) {
                $table->unsignedBigInteger('representative_id')->nullable()->after('tree4_id')->index()->comment('Representative TREE4 id (1206)');
            }
            if (!Schema::hasColumn('customers', 'area_id')) {
                $table->unsignedBigInteger('area_id')->nullable()->after('representative_id')->index();
            }
            if (!Schema::hasColumn('customers', 'customer_type_id')) {
                $table->unsignedBigInteger('customer_type_id')->nullable()->after('area_id')->index();
            }
        });

        if (Schema::hasTable('tree4s') && Schema::hasColumn('customers', 'tree4_id')) {
            DB::statement("
                UPDATE customers
                INNER JOIN tree4s ON tree4s.tree4_name = customers.name AND tree4s.tree3_code = 1205
                SET customers.tree4_id = tree4s.id
                WHERE customers.tree4_id IS NULL
            ");
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'customer_type_id')) {
                $table->dropColumn('customer_type_id');
            }
            if (Schema::hasColumn('customers', 'area_id')) {
                $table->dropColumn('area_id');
            }
            if (Schema::hasColumn('customers', 'representative_id')) {
                $table->dropColumn('representative_id');
            }
            if (Schema::hasColumn('customers', 'tree4_id')) {
                $table->dropColumn('tree4_id');
            }
        });
    }
};
