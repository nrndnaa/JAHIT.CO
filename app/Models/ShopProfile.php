<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopProfile extends Model
{
    protected $table = 'shop_profile';
    protected $primaryKey = 'shop_id';
    public $incrementing = false;

    const CREATED_AT = null;
    const UPDATED_AT = 'sp_updatedAt';

    protected $fillable = [
        'user_id', 'sp_shopName', 'sp_description', 'sp_location', 'sp_phone',
        'sp_paymentType', 'sp_paymentMethod', 'sp_qrImage',
        'sp_bankName', 'sp_bankAccount', 'sp_depositPercentage',
        'sp_fabricWaitDays', 'sp_profileCompleted',
    ];

    protected $casts = [
        'sp_depositPercentage' => 'decimal:2',
        'sp_profileCompleted'  => 'boolean',
    ];

    // The one and only shop row:  ShopProfile::current()
    public static function current(): self
    {
        return static::findOrFail(1);
    }

    public function tailor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function acceptsDeposit(): bool
    {
        return $this->sp_paymentType === 'deposit_or_full';
    }

    public function acceptsCash(): bool
    {
        return in_array($this->sp_paymentMethod, ['cash', 'both']);
    }

    public function acceptsQr(): bool
    {
        return in_array($this->sp_paymentMethod, ['qr', 'both']);
    }
}
