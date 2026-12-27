<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id('service_id');
            $table->string('sr_serviceName', 120);
            $table->text('sr_description')->nullable();
            $table->unsignedSmallInteger('sr_duration')->nullable();     // estimated days
            $table->decimal('sr_startPrice', 10, 2)->nullable();
            $table->boolean('sr_isActive')->default(true);
            $table->timestamp('sr_createdAt')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
