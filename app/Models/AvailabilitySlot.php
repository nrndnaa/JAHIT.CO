<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AvailabilitySlot extends Model
{
    protected $table = 'availability_slots';
    protected $primaryKey = 'slot_id';

    const CREATED_AT = 's_createdAt';
    const UPDATED_AT = null;

    protected $fillable = ['s_slotDate', 's_startTime', 's_endTime', 's_isBooked'];

    protected $casts = [
        's_slotDate' => 'date',
        's_isBooked' => 'boolean',
    ];

    // Free slots from today onwards, earliest first
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('s_isBooked', false)
            ->where('s_slotDate', '>=', now()->toDateString())
            ->orderBy('s_slotDate')->orderBy('s_startTime');
    }

    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class, 'slot_id', 'slot_id');
    }
}
