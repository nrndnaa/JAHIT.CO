<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $table = 'announcements';
    protected $primaryKey = 'announcement_id';

    const CREATED_AT = 'a_createdAt';
    const UPDATED_AT = 'a_updatedAt';

    protected $fillable = ['a_title', 'a_details', 'a_isActive'];

    protected $casts = ['a_isActive' => 'boolean'];

    // For the customer dashboard: Announcement::active()->get()
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('a_isActive', true)->orderByDesc('a_createdAt');
    }
}
