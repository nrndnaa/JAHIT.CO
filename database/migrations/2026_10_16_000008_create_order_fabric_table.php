<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_fabric', function (Blueprint $table) {
            $table->id('fabric_id');
            $table->foreignId('order_id')->unique()->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->enum('f_fabricOption', ['tailor_fabric', 'self_bring', 'post']);
            $table->string('f_trackingNum', 60)->nullable();
            $table->string('f_courierName', 60)->nullable();
            $table->enum('f_measurementType', ['visit_shop', 'sample_garment']);
            $table->boolean('f_sampleGarmentSent')->default(false);
            $table->dateTime('f_deadline')->nullable();                  // chosen date + sp_fabricWaitDays
            $table->dateTime('f_receivedAt')->nullable();                // Kain Diterima
            $table->timestamp('f_createdAt')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_fabric');
    }
};
