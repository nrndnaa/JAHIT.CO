<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id('history_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->string('osh_status', 30);
            $table->string('osh_note')->nullable();
            $table->foreignId('osh_changedBy')->nullable()->constrained('users', 'user_id');  // NULL = system
            $table->timestamp('osh_createdAt')->useCurrent();

            $table->index(['order_id', 'osh_createdAt'], 'idx_hist_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
    }
};
