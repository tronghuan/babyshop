<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NewsletterSubscriber extends Model
{
    protected $fillable = ['email', 'name', 'token', 'is_active', 'subscribed_at'];

    protected $casts = [
        'is_active' => 'boolean',
        'subscribed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (NewsletterSubscriber $s) {
            $s->token ??= Str::random(40);
            $s->subscribed_at ??= now();
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
