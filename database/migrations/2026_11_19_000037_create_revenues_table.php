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
        Schema::create('revenues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dain_id')->index('revenues_dain_id_foreign');
            $table->foreignId('cach_id')->nullable()->index('revenues_cach_id_foreign');
            $table->foreignId('bank_id')->nullable()->index('revenues_bank_id_foreign');
            $table->decimal('cach_name', 18, 2)->nullable();
            $table->decimal('bank_name', 18, 2)->nullable();
            $table->text('note');
            $table->foreignId('branch_id')->index('revenues_branch_id_foreign');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revenues');
    }
};
