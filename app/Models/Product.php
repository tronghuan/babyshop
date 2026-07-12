<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'brand_id', 'supplier_id',
        'name', 'slug', 'sku', 'short_description', 'description', 'cover_image',
        'price', 'sale_price', 'gender', 'age_group',
        'view_count', 'is_active', 'is_featured',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public const AGE_GROUPS = [
        'newborn' => 'Sơ sinh (0-3 tháng)',
        '3-12m'   => '3-12 tháng',
        '1-3'     => '1-3 tuổi',
        '4-6'     => '4-6 tuổi',
        '6+'      => 'Trên 6 tuổi',
    ];

    public const GENDERS = [
        'unisex' => 'Bé trai & gái',
        'boy'    => 'Bé trai',
        'girl'   => 'Bé gái',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    /** Các suất flash sale (cấp sản phẩm) đang chạy — dùng để eager load. */
    public function activeFlashItems(): HasMany
    {
        return $this->hasMany(FlashSaleItem::class)
            ->whereNull('product_variant_id')
            ->whereHas('flashSale', fn ($q) => $q->running());
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** URL ảnh bìa — hỗ trợ cả URL đầy đủ (Unsplash/CDN) lẫn path lưu trong storage. */
    public function getCoverImageUrlAttribute(): string
    {
        if (! $this->cover_image) {
            return 'https://images.unsplash.com/photo-1515488042361-ee00e0ddd4e4?w=400&h=400&fit=crop&auto=format';
        }
        return str_starts_with($this->cover_image, 'http')
            ? $this->cover_image
            : asset('storage/' . $this->cover_image);
    }

    /** Giá flash sale đang áp cho sản phẩm (cấp sản phẩm), hoặc null. */
    public function getFlashPriceAttribute(): ?float
    {
        $item = $this->relationLoaded('activeFlashItems')
            ? $this->activeFlashItems->first()
            : $this->activeFlashItems()->first();

        return $item ? (float) $item->sale_price : null;
    }

    /** Giá hiển thị hiệu lực (ưu tiên flash sale, rồi giá khuyến mãi). */
    public function getEffectivePriceAttribute(): float
    {
        return (float) ($this->flash_price ?? $this->sale_price ?? $this->price);
    }

    public function getHasDiscountAttribute(): bool
    {
        return $this->effective_price < (float) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->has_discount || $this->price <= 0) {
            return 0;
        }
        return (int) round((1 - $this->effective_price / $this->price) * 100);
    }

    /** Tổng tồn kho từ các biến thể (hoặc coi như còn hàng nếu không có biến thể). */
    public function getTotalStockAttribute(): int
    {
        return (int) $this->variants->sum('stock');
    }

    public function getInStockAttribute(): bool
    {
        return $this->variants->isEmpty() ? true : $this->total_stock > 0;
    }
}
