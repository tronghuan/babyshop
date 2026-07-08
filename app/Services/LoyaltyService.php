<?php

namespace App\Services;

use App\Models\LoyaltyTransaction;
use App\Models\MembershipTier;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoyaltyService
{
    /** 1 điểm quy đổi được bao nhiêu tiền khi tiêu. */
    public const POINT_VALUE = 1000;

    /** Cứ chi tiêu bao nhiêu tiền (trên subtotal) thì được 1 điểm. */
    public const EARN_DIVISOR = 10000;

    /** Giá trị tiền của một số điểm. */
    public function pointsToMoney(int $points): float
    {
        return $points * self::POINT_VALUE;
    }

    /** Số điểm tối đa có thể dùng cho một khoản phải trả. */
    public function maxRedeemablePoints(User $user, float $payable): int
    {
        $byMoney = (int) floor($payable / self::POINT_VALUE);
        return max(0, min((int) $user->points_balance, $byMoney));
    }

    /** Điểm cơ bản kiếm được từ một khoản chi tiêu (chưa nhân hệ số hạng). */
    public function basePointsFor(float $amount): int
    {
        return (int) floor($amount / self::EARN_DIVISOR);
    }

    /** Cộng điểm khi đơn hoàn tất giao. Trả về số điểm đã cộng (0 nếu đã cộng trước đó). */
    public function awardForOrder(Order $order): int
    {
        if (! $order->user_id) {
            return 0;
        }
        // Tránh cộng trùng
        if (LoyaltyTransaction::where('order_id', $order->id)->where('type', 'earn')->exists()) {
            return 0;
        }

        return DB::transaction(function () use ($order) {
            $user = User::lockForUpdate()->find($order->user_id);
            if (! $user) {
                return 0;
            }

            $multiplier = (float) ($user->membershipTier->earn_multiplier ?? 1);
            $points = (int) floor($this->basePointsFor((float) $order->subtotal) * $multiplier);
            if ($points <= 0) {
                return 0;
            }

            $user->loyaltyTransactions()->create([
                'order_id' => $order->id,
                'type' => 'earn',
                'points' => $points,
                'description' => "Tích điểm từ đơn {$order->order_number}",
            ]);
            $user->increment('points_balance', $points);
            $user->increment('lifetime_points', $points);
            $order->update(['points_earned' => $points]);

            $this->recalculateTier($user->fresh());

            return $points;
        });
    }

    /** Trừ điểm khi khách dùng điểm để giảm giá. */
    public function redeem(User $user, int $points, ?Order $order = null): void
    {
        $points = min($points, $user->points_balance);
        if ($points <= 0) {
            return;
        }

        $user->loyaltyTransactions()->create([
            'order_id' => $order?->id,
            'type' => 'redeem',
            'points' => -$points,
            'description' => $order ? "Dùng điểm cho đơn {$order->order_number}" : 'Dùng điểm',
        ]);
        $user->decrement('points_balance', $points);
    }

    /** Cập nhật hạng thành viên theo điểm tích lũy trọn đời. */
    public function recalculateTier(User $user): ?MembershipTier
    {
        $tier = MembershipTier::active()
            ->where('min_points', '<=', (int) $user->lifetime_points)
            ->orderByDesc('min_points')
            ->first();

        if ($tier && $user->membership_tier_id !== $tier->id) {
            $user->update(['membership_tier_id' => $tier->id]);
        }

        return $tier;
    }

    /** Hạng kế tiếp và số điểm còn thiếu (cho thanh tiến trình). */
    public function nextTier(User $user): ?MembershipTier
    {
        return MembershipTier::active()
            ->where('min_points', '>', (int) $user->lifetime_points)
            ->orderBy('min_points')
            ->first();
    }
}
