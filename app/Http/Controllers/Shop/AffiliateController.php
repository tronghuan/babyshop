<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Affiliate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AffiliateController extends Controller
{
    public function index()
    {
        $affiliate = Auth::user()->affiliate;
        $affiliate?->load(['conversions.order']);

        return view('shop.account.affiliate', [
            'affiliate' => $affiliate,
            'shareUrl' => $affiliate ? url('/?ref=' . $affiliate->code) : null,
        ]);
    }

    public function register()
    {
        $user = Auth::user();

        if (! $user->affiliate) {
            $user->affiliate()->create([
                'code' => $this->uniqueCode($user->name),
                'commission_rate' => 5,
            ]);
        }

        return redirect()->route('shop.account.affiliate')
            ->with('success', 'Chúc mừng! Bạn đã tham gia chương trình tiếp thị liên kết.');
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::upper(Str::slug(Str::substr($name, 0, 6), ''));
        $base = $base !== '' ? $base : 'AFF';

        do {
            $code = $base . Str::upper(Str::random(4));
        } while (Affiliate::where('code', $code)->exists());

        return $code;
    }
}
