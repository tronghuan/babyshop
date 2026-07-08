<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $sub = NewsletterSubscriber::firstOrNew(['email' => $data['email']]);
        $sub->name = $data['name'] ?? $sub->name;
        $sub->is_active = true;
        $sub->save();

        return back()->with('success', 'Cảm ơn bạn đã đăng ký nhận bản tin Babyshop!');
    }

    public function unsubscribe(string $token)
    {
        $sub = NewsletterSubscriber::where('token', $token)->first();
        if ($sub) {
            $sub->update(['is_active' => false]);
        }

        return redirect()->route('shop.home')->with('success', 'Bạn đã hủy đăng ký nhận bản tin.');
    }
}
