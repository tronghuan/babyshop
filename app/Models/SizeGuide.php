<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SizeGuide extends Model
{
    protected $fillable = [
        'category_id', 'title', 'slug', 'gender', 'description', 'rows', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'rows' => 'array',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getGenderLabelAttribute(): string
    {
        return Product::GENDERS[$this->gender] ?? $this->gender;
    }
}
