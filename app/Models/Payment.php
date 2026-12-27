<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Payment extends Model
{
    protected $table = 'payments';
    protected $primaryKey = 'payment_id';
    public $timestamps = false;      // p_paidAt is filled by the database

    protected $fillable = [
        'order_id', 'p_splitType', 'p_paymentMethod', 'p_amountPaid', 'p_receiptPath',
        'p_status', 'p_rejectReason', 'p_paidAt', 'p_confirmedAt',
    ];

    protected $casts = [
        'p_amountPaid'  => 'decimal:2',
        'p_paidAt'      => 'datetime',
        'p_confirmedAt' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    // Tailor presses "Pembayaran Diterima"
    public function confirm(): void
    {
        DB::transaction(function () {
            $this->update(['p_status' => 'confirmed', 'p_confirmedAt' => now(), 'p_rejectReason' => null]);
            $this->order->recalculatePayments();
        });
    }

    // Tailor says the receipt is invalid
    public function reject(string $reason): void
    {
        $this->update(['p_status' => 'rejected', 'p_rejectReason' => $reason]);
    }
}
