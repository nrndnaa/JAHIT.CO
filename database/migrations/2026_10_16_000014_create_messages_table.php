<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id('message_id');
            $table->foreignId('booking_id')->constrained('bookings', 'booking_id')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users', 'user_id');
            $table->text('msg_content')->nullable();
            $table->string('msg_attachment')->nullable();
            $table->dateTime('msg_readAt')->nullable();
            $table->timestamp('msg_sendAt')->useCurrent();

            $table->index(['booking_id', 'msg_sendAt'], 'idx_msg_booking');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
