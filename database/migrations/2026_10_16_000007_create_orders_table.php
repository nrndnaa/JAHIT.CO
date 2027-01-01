<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id('order_id');
            $table->foreignId('booking_id')->unique()->constrained('bookings', 'booking_id');
            $table->string('o_orderNumber', 20)->unique();               // e.g. TJ-2026-0001
            $table->enum('o_status', [
                'awaiting_fabric_choice',   // approved, customer must press Pilihan Kain
                'awaiting_fabric',          // waiting for fabric (auto-cancel timer runs)
                'fabric_received',          // Kain Diterima, customer can pay
                'in_progress',              // Dalam Proses Jahitan
                'finished',                 // Order Siap
                'awaiting_collection',      // collection method chosen
                'completed',                // Sahkan Penerimaan
                'cancelled',
            ])->default('awaiting_fabric_choice');
            $table->string('o_cancelReason')->nullable();

            // pricing (tailor fills this in the approval popup)
            $table->decimal('o_totalPrice', 10, 2);
            $table->decimal('o_depositAmount', 10, 2)->nullable();       // NULL when shop is full_only
            $table->decimal('o_amountPaid', 10, 2)->default(0);          // sum of CONFIRMED payments
            $table->enum('o_paymentOption', ['deposit', 'full'])->nullable();
            $table->enum('o_paymentStatus', ['unpaid', 'deposit_paid', 'fully_paid'])->default('unpaid');

            // timeline / delay
            $table->date('o_expectedCompletion')->nullable();
            $table->date('o_originalCompletion')->nullable();
            $table->boolean('o_isDelayed')->default(false);
            $table->unsignedTinyInteger('o_delayCount')->default(0);
            $table->dateTime('o_finishedAt')->nullable();
            $table->dateTime('o_completedAt')->nullable();
            $table->timestamp('o_createdAt')->useCurrent();
            $table->timestamp('o_updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index('o_status', 'idx_ord_status');
        });

        if (DB::getDriverName() === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement("CREATE TRIGGER chk_deposit_{$event} BEFORE {$event} ON orders WHEN NEW.o_depositAmount IS NOT NULL AND NEW.o_depositAmount >= NEW.o_totalPrice BEGIN SELECT RAISE(ABORT, 'chk_deposit'); END");
            }
        } else {
            DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_deposit CHECK (o_depositAmount IS NULL OR o_depositAmount < o_totalPrice)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
