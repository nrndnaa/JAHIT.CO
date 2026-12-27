<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('shop_profile', 'sp_maxActiveOrders')) {
            Schema::table('shop_profile', function ($table) {
                $table->dropColumn('sp_maxActiveOrders');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('shop_profile', 'sp_maxActiveOrders')) {
            Schema::table('shop_profile', function ($table) {
                $table->unsignedSmallInteger('sp_maxActiveOrders')->nullable();
            });
        }
    }
};
