<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('user_id');
            $table->string('u_name', 120);
            $table->string('u_email', 150)->unique();
            $table->string('u_password');                       // store a hash only
            $table->enum('u_role', ['tailor', 'customer'])->default('customer');
            $table->string('u_phone', 20);
            $table->boolean('u_isActive')->default(true);
            $table->rememberToken();
            $table->timestamp('u_createdAt')->useCurrent();
            $table->timestamp('u_updatedAt')->useCurrent()->useCurrentOnUpdate();

            // Only ONE tailor account can ever exist (NULL for customers, 1 for the tailor)
            $table->tinyInteger('u_tailorFlag')->nullable()
                ->storedAs("CASE WHEN u_role = 'tailor' THEN 1 ELSE NULL END")->unique('uq_single_tailor');
        });

        // needed when SESSION_DRIVER=database (Laravel default)
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
