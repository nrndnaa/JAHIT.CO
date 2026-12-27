<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id('notification_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings', 'booking_id')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->string('n_title', 150);
            $table->string('n_message')->nullable();
            $table->boolean('n_isRead')->default(false);
            $table->timestamp('n_createdAt')->useCurrent();

            $table->index(['user_id', 'n_isRead'], 'idx_n_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
