<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_collection', function (Blueprint $table) {
            $table->id('collection_id');
            $table->foreignId('order_id')->unique()->constrained('orders', 'order_id')->cascadeOnDelete();
            $table->enum('oc_method', ['self_pickup', 'post']);
            $table->foreignId('appointment_id')->nullable()->constrained('appointments', 'appointment_id');
            $table->foreignId('address_id')->nullable()->constrained('user_addresses', 'address_id')->nullOnDelete();
            // snapshot copied from the chosen address, so later edits never change old orders
            $table->string('oc_recipientName', 120)->nullable();
            $table->string('oc_recipientPhone', 20)->nullable();
            $table->string('oc_shippingAddress', 500)->nullable();
            $table->string('oc_trackingNum', 60)->nullable();            // entered by tailor when posting
            $table->string('oc_courierName', 60)->nullable();
            $table->dateTime('oc_confirmedAt')->nullable();              // Sahkan Penerimaan
            $table->timestamp('oc_createdAt')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_collection');
    }
};
