<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $table = 'messages';
    protected $primaryKey = 'message_id';
    public $timestamps = false;      // msg_sendAt is filled by the database

    protected $fillable = ['booking_id', 'sender_id', 'msg_content', 'msg_attachment', 'msg_readAt'];

    protected $casts = [
        'msg_readAt' => 'datetime',
        'msg_sendAt' => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id', 'user_id');
    }
}
