<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_profile', function (Blueprint $table) {
            $table->unsignedTinyInteger('shop_id')->default(1)->primary();
            $table->foreignId('user_id')->unique()->constrained('users', 'user_id');   // the tailor
            $table->string('sp_shopName', 150);
            $table->text('sp_description')->nullable();
            $table->string('sp_location')->nullable();
            $table->string('sp_phone', 20)->nullable();
            $table->unsignedSmallInteger('sp_maxActiveOrders')->nullable();           // NULL = no limit
            $table->enum('sp_paymentType', ['deposit_or_full', 'full_only'])->default('deposit_or_full');
            $table->enum('sp_paymentMethod', ['cash', 'qr', 'both'])->default('both');
            $table->string('sp_qrImage')->nullable();
            $table->string('sp_bankName', 80)->nullable();
            $table->string('sp_bankAccount', 40)->nullable();
            $table->decimal('sp_depositPercentage', 5, 2)->nullable();                // default for approval popup
            $table->unsignedTinyInteger('sp_fabricWaitDays')->default(7);
            $table->boolean('sp_profileCompleted')->default(false);                   // booking locked until true
            $table->timestamp('sp_updatedAt')->useCurrent()->useCurrentOnUpdate();
        });

        // Exactly one shop row allowed
        if (DB::getDriverName() === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement("CREATE TRIGGER chk_single_shop_{$event} BEFORE {$event} ON shop_profile WHEN NEW.shop_id != 1 BEGIN SELECT RAISE(ABORT, 'chk_single_shop'); END");
            }
        } else {
            DB::statement('ALTER TABLE shop_profile ADD CONSTRAINT chk_single_shop CHECK (shop_id = 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_profile');
    }
};
