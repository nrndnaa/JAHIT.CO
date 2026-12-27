<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id('payment_id');
            $table->foreignId('order_id')->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->enum('p_splitType', ['deposit', 'balance', 'full']);
            $table->enum('p_paymentMethod', ['cash', 'qr']);
            $table->decimal('p_amountPaid', 10, 2);
            $table->string('p_receiptPath')->nullable();                 // QR: customer uploads receipt
            $table->enum('p_status', ['pending', 'confirmed', 'rejected'])->default('pending');
            $table->string('p_rejectReason')->nullable();
            $table->timestamp('p_paidAt')->useCurrent();                 // customer submitted
            $table->dateTime('p_confirmedAt')->nullable();               // Pembayaran Diterima

            $table->index('p_status', 'idx_pay_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
