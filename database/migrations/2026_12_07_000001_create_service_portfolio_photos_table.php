<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_portfolio_photos', function (Blueprint $table) {
            $table->id('photo_id');
            $table->foreignId('service_id')->constrained('services', 'service_id')->cascadeOnDelete();
            $table->string('photo_path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_portfolio_photos');
    }
};
