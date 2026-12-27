<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id('booking_id');
            $table->foreignId('customer_id')->constrained('users', 'user_id');
            $table->foreignId('service_id')->constrained('services', 'service_id');
            $table->string('b_style', 150)->nullable();
            $table->string('b_occasion', 150)->nullable();
            $table->string('b_color', 80)->nullable();
            $table->unsignedTinyInteger('b_quantity')->default(1);
            $table->text('b_notes')->nullable();
            $table->string('b_referenceImage')->nullable();
            $table->enum('b_status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->string('b_rejectionReason', 500)->nullable();        // required by app when rejected
            $table->dateTime('b_respondedAt')->nullable();
            $table->timestamp('b_createdAt')->useCurrent();
            $table->timestamp('b_updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index('b_status', 'idx_bk_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
