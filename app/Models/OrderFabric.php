<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderFabric extends Model
{
    protected $table = 'order_fabric';
    protected $primaryKey = 'fabric_id';

    const CREATED_AT = 'f_createdAt';
    const UPDATED_AT = null;

    protected $fillable = [
        'order_id', 'f_fabricOption', 'f_trackingNum', 'f_courierName',
        'f_measurementType', 'f_sampleGarmentSent', 'f_deadline', 'f_receivedAt',
    ];

    protected $casts = [
        'f_sampleGarmentSent' => 'boolean',
        'f_deadline'          => 'datetime',
        'f_receivedAt'        => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }
}
