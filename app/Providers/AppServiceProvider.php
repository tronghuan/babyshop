<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Nhà cung cấp SMS: 'log' = mô phỏng. Cắm driver thật sau này.
        $this->app->bind(\App\Services\Sms\SmsSender::class, function () {
            return match (config('services.sms.driver', 'log')) {
                default => new \App\Services\Sms\LogSmsSender(),
            };
        });

        // Trợ lý chatbot: có ANTHROPIC_API_KEY → Claude thật, ngược lại → bản mô phỏng.
        $this->app->bind(\App\Services\Chatbot\ChatbotAssistant::class, function ($app) {
            return config('services.anthropic.api_key')
                ? $app->make(\App\Services\Chatbot\ClaudeAssistant::class)
                : $app->make(\App\Services\Chatbot\MockAssistant::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Cộng điểm thưởng khi đơn hoàn tất
        \App\Models\Order::observe(\App\Observers\OrderObserver::class);

        // Báo "hàng về" khi biến thể có hàng trở lại
        \App\Models\ProductVariant::observe(\App\Observers\ProductVariantObserver::class);

        // Định dạng tiền VND: @vnd($amount)
        Blade::directive('vnd', function ($expression) {
            return "<?php echo number_format((float)($expression), 0, ',', '.') . ' ₫'; ?>";
        });

        // Gộp giỏ hàng khách vãng lai vào tài khoản khi đăng nhập
        Event::listen(function (Login $event) {
            app(CartService::class)->mergeGuestCartInto($event->user->getAuthIdentifier());
        });

        // Chia sẻ dữ liệu chung cho header storefront (menu danh mục + số lượng giỏ)
        View::composer('shop.partials.header', function ($view) {
            $view->with('navCategories', \App\Models\Category::active()->roots()
                ->with(['children' => fn ($q) => $q->active()->orderBy('sort_order')])
                ->orderBy('sort_order')->get());
            $view->with('cartCount', app(CartService::class)->current()->item_count);
        });

        // Danh sách product_id đang có trong wishlist mặc định (cho nút tim). Chỉ khi đã đăng nhập.
        View::composer('shop.*', function ($view) {
            $ids = [];
            if (\Illuminate\Support\Facades\Auth::check()) {
                $ids = \App\Models\WishlistItem::whereHas('wishlist', fn ($q) => $q
                    ->where('user_id', \Illuminate\Support\Facades\Auth::id())
                    ->where('type', 'wishlist')->where('is_default', true))
                    ->pluck('product_id')->all();
            }
            $view->with('wishlistProductIds', $ids);
        });
    }
}

