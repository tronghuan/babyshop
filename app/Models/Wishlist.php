<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Wishlist extends Model
{
    protected $fillable = [
        'user_id', 'name', 'type', 'share_token', 'event_date', 'description', 'is_default',
    ];

    protected $casts = [
        'event_date' => 'date',
        'is_default' => 'boolean',
    ];

    protected static function booted(): void
    {
        // Registry luôn có token chia sẻ
        static::saving(function (Wishlist $wishlist) {
            if ($wishlist->type === 'registry' && ! $wishlist->share_token) {
                $wishlist->share_token = Str::lower(Str::random(12));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function scopeWishlists($query)
    {
        return $query->where('type', 'wishlist');
    }

    public function scopeRegistries($query)
    {
        return $query->where('type', 'registry');
    }
}
