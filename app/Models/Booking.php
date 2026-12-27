<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $table = 'bookings';
    protected $primaryKey = 'booking_id';

    const CREATED_AT = 'b_createdAt';
    const UPDATED_AT = 'b_updatedAt';

    protected $fillable = [
        'customer_id', 'service_id', 'b_style', 'b_occasion', 'b_color', 'b_quantity',
        'b_notes', 'b_referenceImage', 'b_status', 'b_rejectionReason', 'b_respondedAt',
    ];

    protected $casts = ['b_respondedAt' => 'datetime'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id', 'user_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id', 'service_id');
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'booking_id', 'booking_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'booking_id', 'booking_id')->orderBy('msg_sendAt');
    }
}
