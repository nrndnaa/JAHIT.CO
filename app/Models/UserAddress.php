<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class UserAddress extends Model
{
    protected $table = 'user_addresses';
    protected $primaryKey = 'address_id';

    const CREATED_AT = 'ad_createdAt';
    const UPDATED_AT = 'ad_updatedAt';

    protected $fillable = [
        'user_id', 'ad_label', 'ad_recipientName', 'ad_phone', 'ad_line1',
        'ad_line2', 'ad_postcode', 'ad_city', 'ad_state', 'ad_isDefault',
    ];

    protected $casts = ['ad_isDefault' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    // Make this the user's only default address (DB allows just one)
    public function makeDefault(): void
    {
        DB::transaction(function () {
            static::where('user_id', $this->user_id)
                ->where('address_id', '!=', $this->address_id)
                ->update(['ad_isDefault' => false]);

            $this->update(['ad_isDefault' => true]);
        });
    }

    // One-line text copied into order_collection when the customer picks this address
    public function getFullAddressAttribute(): string
    {
        return collect([$this->ad_line1, $this->ad_line2,
            trim($this->ad_postcode . ' ' . $this->ad_city), $this->ad_state])
            ->filter()->implode(', ');
    }
}
