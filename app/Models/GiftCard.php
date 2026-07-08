<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GiftCard extends Model
{
    protected $fillable = [
        'code', 'initial_balance', 'balance', 'issued_to', 'recipient_email', 'expires_at', 'is_active',
    ];

    protected $casts = [
        'initial_balance' => 'decimal:2',
        'balance' => 'decimal:2',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(GiftCardTransaction::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_to');
    }

    public function isRedeemable(): bool
    {
        if (! $this->is_active || $this->balance <= 0) {
            return false;
        }
        if ($this->expires_at && now()->gt($this->expires_at)) {
            return false;
        }
        return true;
    }
}
