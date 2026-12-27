<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_addons', function (Blueprint $table) {
            $table->id('booking_addon_id');
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('addon_id')->nullable();

            // snapshot of the add-on at booking time, so later catalogue
            // edits or price changes don't alter existing orders
            $table->string('ba_name');
            $table->decimal('ba_price', 10, 2)->default(0);
            $table->unsignedInteger('ba_quantity')->default(1);

            $table->timestamps();

            $table->foreign('booking_id')->references('booking_id')->on('bookings')->cascadeOnDelete();
            $table->foreign('addon_id')->references('addon_id')->on('addons')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_addons');
    }
};
