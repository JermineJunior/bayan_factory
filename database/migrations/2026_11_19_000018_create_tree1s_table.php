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
        Schema::create('tree1s', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary(); // Not AUTO_INCREMENT in the original schema
            $table->string('tree1_name')->unique();
            $table->integer('tree1_code')->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tree1s');
    }
};
