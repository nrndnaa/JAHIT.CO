<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id('appointment_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->foreignId('slot_id')->unique()->constrained('availability_slots', 'slot_id');  // unique = no double booking
            $table->enum('ap_purpose', ['fabric_measurement', 'pickup']);
            $table->enum('ap_status', ['booked', 'attended', 'missed', 'cancelled'])->default('booked');
            $table->timestamp('ap_createdAt')->useCurrent();

            $table->unique(['order_id', 'ap_purpose'], 'uq_order_purpose');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
