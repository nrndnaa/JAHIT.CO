<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE payments MODIFY p_splitType ENUM('deposit', 'balance', 'full', 'postage') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE payments SET p_splitType = 'balance' WHERE p_splitType = 'postage'");
        DB::statement("ALTER TABLE payments MODIFY p_splitType ENUM('deposit', 'balance', 'full') NOT NULL");
    }
};
