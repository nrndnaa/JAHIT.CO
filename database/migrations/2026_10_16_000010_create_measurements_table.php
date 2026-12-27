<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('measurements', function (Blueprint $table) {
            $table->id('measurement_id');
            $table->foreignId('order_id')->unique()->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->decimal('m_chest', 5, 1)->nullable();
            $table->decimal('m_waist', 5, 1)->nullable();
            $table->decimal('m_hips', 5, 1)->nullable();
            $table->decimal('m_sleeveLength', 5, 1)->nullable();
            $table->decimal('m_shoulder', 5, 1)->nullable();
            $table->decimal('m_armhole', 5, 1)->nullable();
            $table->decimal('m_dressLength', 5, 1)->nullable();
            $table->enum('m_unit', ['cm', 'inch'])->default('cm');
            $table->string('m_notes')->nullable();
            $table->dateTime('m_takenAt')->nullable();
            $table->timestamp('m_updatedAt')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurements');
    }
};
