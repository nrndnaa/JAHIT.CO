<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_history';
    protected $primaryKey = 'history_id';
    public $timestamps = false;      // osh_createdAt is filled by the database

    protected $fillable = ['order_id', 'osh_status', 'osh_note', 'osh_changedBy'];

    protected $casts = ['osh_createdAt' => 'datetime'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'osh_changedBy', 'user_id');
    }
}
