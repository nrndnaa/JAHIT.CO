<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Measurement extends Model
{
    protected $table = 'measurements';
    protected $primaryKey = 'measurement_id';

    const CREATED_AT = null;
    const UPDATED_AT = 'm_updatedAt';

    protected $fillable = [
        'order_id', 'm_chest', 'm_waist', 'm_hips', 'm_sleeveLength', 'm_shoulder',
        'm_armhole', 'm_dressLength', 'm_unit', 'm_notes', 'm_takenAt',
    ];

    protected $casts = [
        'm_chest' => 'decimal:1', 'm_waist' => 'decimal:1', 'm_hips' => 'decimal:1',
        'm_sleeveLength' => 'decimal:1', 'm_shoulder' => 'decimal:1',
        'm_armhole' => 'decimal:1', 'm_dressLength' => 'decimal:1',
        'm_takenAt' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }
}
