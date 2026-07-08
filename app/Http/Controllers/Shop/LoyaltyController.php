<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\MembershipTier;
use App\Services\LoyaltyService;
use Illuminate\Support\Facades\Auth;

class LoyaltyController extends Controller
{
    public function __construct(private LoyaltyService $loyalty)
    {
    }

    public function index()
    {
        $user = Auth::user();
        $user->loadMissing('membershipTier');

        $transactions = $user->loyaltyTransactions()->with('order')->take(30)->get();
        $tiers = MembershipTier::active()->orderBy('min_points')->get();
        $nextTier = $this->loyalty->nextTier($user);

        return view('shop.account.loyalty', [
            'user' => $user,
            'transactions' => $transactions,
            'tiers' => $tiers,
            'currentTier' => $user->membershipTier,
            'nextTier' => $nextTier,
            'pointValue' => LoyaltyService::POINT_VALUE,
        ]);
    }
}
