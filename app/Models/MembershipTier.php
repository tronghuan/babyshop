<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipTier extends Model
{
    protected $fillable = [
        'name', 'slug', 'min_points', 'earn_multiplier', 'discount_percent',
        'color', 'benefits', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'min_points' => 'integer',
        'earn_multiplier' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
