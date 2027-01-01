<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id('address_id');
            $table->foreignId('user_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->string('ad_label', 50)->nullable();         // Home / Office / Parents
            $table->string('ad_recipientName', 120);
            $table->string('ad_phone', 20);
            $table->string('ad_line1');
            $table->string('ad_line2')->nullable();
            $table->string('ad_postcode', 10);
            $table->string('ad_city', 80);
            $table->string('ad_state', 60);
            $table->boolean('ad_isDefault')->default(false);
            $table->timestamp('ad_createdAt')->useCurrent();
            $table->timestamp('ad_updatedAt')->useCurrent()->useCurrentOnUpdate();

            // At most ONE default address per user
            $table->unsignedBigInteger('ad_defaultKey')->nullable()
                ->virtualAs('CASE WHEN ad_isDefault = 1 THEN user_id ELSE NULL END')->unique('uq_one_default');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};
