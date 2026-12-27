<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_collection', function (Blueprint $table) {
            $table->decimal('oc_postageFee', 10, 2)->nullable()->after('oc_shippingAddress');
        });
    }

    public function down(): void
    {
        Schema::table('order_collection', function (Blueprint $table) {
            $table->dropColumn('oc_postageFee');
        });
    }
};
