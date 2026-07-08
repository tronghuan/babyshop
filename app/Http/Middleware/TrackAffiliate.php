<?php

namespace App\Http\Middleware;

use App\Models\Affiliate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackAffiliate
{
    /** Gắn mã giới thiệu từ ?ref=CODE vào session và đếm lượt click (1 lần/phiên). */
    public function handle(Request $request, Closure $next): Response
    {
        $ref = $request->query('ref');

        if ($ref && session('affiliate_ref') !== $ref) {
            $affiliate = Affiliate::where('code', $ref)->where('is_active', true)->first();
            if ($affiliate) {
                session(['affiliate_ref' => $ref]);
                $affiliate->increment('clicks');
            }
        }

        return $next($request);
    }
}
