<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $table = 'services';
    protected $primaryKey = 'service_id';

    const CREATED_AT = 'sr_createdAt';
    const UPDATED_AT = null;

    protected $fillable = ['sr_serviceName', 'sr_description', 'sr_referencePhoto', 'sr_duration', 'sr_startPrice', 'sr_isActive'];

    protected $casts = [
        'sr_startPrice' => 'decimal:2',
        'sr_isActive'   => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('sr_isActive', true);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'service_id', 'service_id');
    }
}
