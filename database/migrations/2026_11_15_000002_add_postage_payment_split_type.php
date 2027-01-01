<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('p_splitType', ['deposit', 'balance', 'full', 'postage'])->change();
        });
    }

    public function down(): void
    {
        DB::statement("UPDATE payments SET p_splitType = 'balance' WHERE p_splitType = 'postage'");
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('p_splitType', ['deposit', 'balance', 'full'])->change();
        });
    }
};
