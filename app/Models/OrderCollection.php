<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderCollection extends Model
{
    protected $table = 'order_collection';
    protected $primaryKey = 'collection_id';

    const CREATED_AT = 'oc_createdAt';
    const UPDATED_AT = null;

    protected $fillable = [
        'order_id', 'oc_method', 'appointment_id', 'address_id',
        'oc_recipientName', 'oc_recipientPhone', 'oc_shippingAddress',
        'oc_trackingNum', 'oc_courierName', 'oc_confirmedAt',
    ];

    protected $casts = ['oc_confirmedAt' => 'datetime'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'appointment_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(UserAddress::class, 'address_id', 'address_id');
    }

    // Copy a saved address into this row (snapshot) so later edits don't change old orders
    public function useAddress(UserAddress $address): void
    {
        $this->fill([
            'address_id'         => $address->address_id,
            'oc_recipientName'   => $address->ad_recipientName,
            'oc_recipientPhone'  => $address->ad_phone,
            'oc_shippingAddress' => $address->full_address,
        ]);
    }
}
