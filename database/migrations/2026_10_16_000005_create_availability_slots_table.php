<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('availability_slots', function (Blueprint $table) {
            $table->id('slot_id');
            $table->date('s_slotDate');
            $table->time('s_startTime');
            $table->time('s_endTime');
            $table->boolean('s_isBooked')->default(false);
            $table->timestamp('s_createdAt')->useCurrent();

            $table->unique(['s_slotDate', 's_startTime'], 'uq_slot');
        });

        if (DB::getDriverName() === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement("CREATE TRIGGER chk_slot_time_{$event} BEFORE {$event} ON availability_slots WHEN NEW.s_endTime <= NEW.s_startTime BEGIN SELECT RAISE(ABORT, 'chk_slot_time'); END");
            }
        } else {
            DB::statement('ALTER TABLE availability_slots ADD CONSTRAINT chk_slot_time CHECK (s_endTime > s_startTime)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('availability_slots');
    }
};
