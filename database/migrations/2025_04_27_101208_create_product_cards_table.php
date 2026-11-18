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
        Schema::create('product_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete(); // الصنف المرتبط
            $table->integer('document_number')->nullable(); // رقم المستند
            $table->string('note')->nullable(); // بيان الحركة
            $table->integer('quantity_in')->default(0); // كمية واردة
            $table->integer('quantity_out')->default(0); // كمية منصرفة
            $table->integer('balance')->default(0); // الرصيد بعد الحركة
            $table->tinyInteger('type');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_cards');
    }
};
