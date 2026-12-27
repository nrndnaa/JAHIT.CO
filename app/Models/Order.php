<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    protected $table = 'orders';
    protected $primaryKey = 'order_id';

    const CREATED_AT = 'o_createdAt';
    const UPDATED_AT = 'o_updatedAt';

    protected $fillable = [
        'booking_id', 'o_orderNumber', 'o_status', 'o_cancelReason',
        'o_totalPrice', 'o_depositAmount', 'o_amountPaid', 'o_paymentOption', 'o_paymentStatus',
        'o_expectedCompletion', 'o_originalCompletion', 'o_isDelayed', 'o_delayCount',
        'o_finishedAt', 'o_completedAt',
    ];

    protected $casts = [
        'o_totalPrice'         => 'decimal:2',
        'o_depositAmount'      => 'decimal:2',
        'o_amountPaid'         => 'decimal:2',
        'o_expectedCompletion' => 'date',
        'o_originalCompletion' => 'date',
        'o_isDelayed'          => 'boolean',
        'o_finishedAt'         => 'datetime',
        'o_completedAt'        => 'datetime',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }

    public function fabric(): HasOne
    {
        return $this->hasOne(OrderFabric::class, 'order_id', 'order_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'order_id', 'order_id');
    }

    public function measurement(): HasOne
    {
        return $this->hasOne(Measurement::class, 'order_id', 'order_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'order_id', 'order_id');
    }

    public function collection(): HasOne
    {
        return $this->hasOne(OrderCollection::class, 'order_id', 'order_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id', 'order_id')->orderBy('osh_createdAt');
    }

    // Amount the customer still owes
    public function getBalanceDueAttribute(): string
    {
        return number_format(max(0, $this->o_totalPrice - $this->o_amountPaid), 2, '.', '');
    }

    // Change status AND write the tracking history row in one step
    public function changeStatus(string $status, ?string $note = null, ?int $userId = null): void
    {
        DB::transaction(function () use ($status, $note, $userId) {
            $this->update(['o_status' => $status]);

            $this->statusHistory()->create([
                'osh_status'    => $status,
                'osh_note'      => $note,
                'osh_changedBy' => $userId,
            ]);
        });
    }

    // Tailor extends the finish date -> order shows as delayed to the customer
    public function updateExpectedCompletion($newDate): void
    {
        $new = \Illuminate\Support\Carbon::parse($newDate);

        if ($this->o_expectedCompletion === null) {
            $this->update([
                'o_expectedCompletion' => $new,
                'o_originalCompletion' => $new,
            ]);
            return;
        }

        $delayed = $new->gt($this->o_expectedCompletion);

        $this->update([
            'o_expectedCompletion' => $new,
            'o_isDelayed'          => $this->o_isDelayed || $delayed,
            'o_delayCount'         => $this->o_delayCount + ($delayed ? 1 : 0),
        ]);
    }

    // Recalculate paid total + status from CONFIRMED payments only
    public function recalculatePayments(): void
    {
        $paid = (float) $this->payments()->where('p_status', 'confirmed')->sum('p_amountPaid');

        $status = 'unpaid';
        if ($paid > 0) {
            $status = $paid >= (float) $this->o_totalPrice ? 'fully_paid' : 'deposit_paid';
        }

        $this->update(['o_amountPaid' => $paid, 'o_paymentStatus' => $status]);
    }
}
