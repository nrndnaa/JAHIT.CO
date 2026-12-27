<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    protected $table = 'users';
    protected $primaryKey = 'user_id';

    const CREATED_AT = 'u_createdAt';
    const UPDATED_AT = 'u_updatedAt';

    protected $fillable = ['u_name', 'u_email', 'u_password', 'u_role', 'u_phone', 'u_isActive'];

    protected $hidden = ['u_password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'u_password' => 'hashed',   // auto-hashes on save. Do NOT call Hash::make() as well.
            'u_isActive' => 'boolean',
        ];
    }

    // Login uses u_password instead of "password"
    public function getAuthPassword(): string
    {
        return $this->u_password;
    }

    public function isTailor(): bool
    {
        return $this->u_role === 'tailor';
    }

    public function isCustomer(): bool
    {
        return $this->u_role === 'customer';
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class, 'user_id', 'user_id');
    }

    public function defaultAddress(): HasOne
    {
        return $this->hasOne(UserAddress::class, 'user_id', 'user_id')->where('ad_isDefault', true);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id', 'user_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id', 'user_id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class, 'user_id', 'user_id');
    }
}
