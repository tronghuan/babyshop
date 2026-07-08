<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BabyProfile extends Model
{
    protected $fillable = [
        'user_id', 'name', 'gender', 'birthday', 'height', 'weight', 'avatar', 'note',
    ];

    protected $casts = [
        'birthday' => 'date',
        'height' => 'decimal:1',
        'weight' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Tuổi tính theo tháng (làm tròn xuống). */
    public function getAgeInMonthsAttribute(): ?int
    {
        if (! $this->birthday) {
            return null;
        }
        return (int) $this->birthday->diffInMonths(Carbon::now());
    }

    /** Mô tả tuổi thân thiện: "8 tháng", "2 tuổi 3 tháng". */
    public function getAgeLabelAttribute(): string
    {
        $months = $this->age_in_months;
        if ($months === null) {
            return 'Chưa rõ tuổi';
        }
        if ($months < 24) {
            return "{$months} tháng";
        }
        $years = intdiv($months, 12);
        $rem = $months % 12;
        return $rem ? "{$years} tuổi {$rem} tháng" : "{$years} tuổi";
    }

    /** Map tuổi hiện tại → nhóm tuổi sản phẩm (khóa trong Product::AGE_GROUPS). */
    public function getAgeGroupAttribute(): ?string
    {
        $months = $this->age_in_months;
        if ($months === null) {
            return null;
        }
        return match (true) {
            $months < 3   => 'newborn',
            $months < 12  => '3-12m',
            $months < 36  => '1-3',
            $months < 72  => '4-6',
            default       => '6+',
        };
    }
}
