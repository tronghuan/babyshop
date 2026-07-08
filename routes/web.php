<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Shop\AddressController;
use App\Http\Controllers\Shop\AffiliateController;
use App\Http\Controllers\Shop\BabyProfileController;
use App\Http\Controllers\Shop\BlogController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CatalogController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\ComboController;
use App\Http\Controllers\Shop\FlashSaleController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\OrderController;
use App\Http\Controllers\Shop\SearchController;
use App\Http\Controllers\Shop\SizeGuideController;
use App\Http\Controllers\Shop\SubscriptionController;
use App\Http\Controllers\Shop\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storefront (khách hàng)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('shop.home');

Route::get('/san-pham', [CatalogController::class, 'index'])->name('shop.catalog');
Route::get('/danh-muc/{category:slug}', [CatalogController::class, 'index'])->name('shop.category');
Route::get('/san-pham/{product:slug}', [CatalogController::class, 'show'])->name('shop.product');

Route::get('/tim-kiem/goi-y', [SearchController::class, 'autocomplete'])->name('shop.search.autocomplete');

// Giỏ hàng
Route::prefix('gio-hang')->name('shop.cart')->group(function () {
    Route::get('/', [CartController::class, 'index']);
    Route::get('/mini', [CartController::class, 'mini'])->name('.mini');
    Route::post('/them', [CartController::class, 'add'])->name('.add');
    Route::patch('/{item}', [CartController::class, 'update'])->name('.update');
    Route::delete('/{item}', [CartController::class, 'remove'])->name('.remove');
});

// Thanh toán
Route::get('/thanh-toan', [CheckoutController::class, 'index'])->name('shop.checkout');
Route::post('/thanh-toan', [CheckoutController::class, 'store'])->name('shop.checkout.store');
Route::post('/thanh-toan/phi-ship', [CheckoutController::class, 'estimateShipping'])->name('shop.checkout.ship');
Route::post('/thanh-toan/ma-giam-gia', [CheckoutController::class, 'applyCoupon'])->name('shop.checkout.coupon');
Route::delete('/thanh-toan/ma-giam-gia', [CheckoutController::class, 'removeCoupon'])->name('shop.checkout.coupon.remove');
Route::post('/thanh-toan/the-qua-tang', [CheckoutController::class, 'applyGiftCard'])->name('shop.checkout.giftcard');
Route::delete('/thanh-toan/the-qua-tang', [CheckoutController::class, 'removeGiftCard'])->name('shop.checkout.giftcard.remove');
Route::post('/thanh-toan/diem-thuong', [CheckoutController::class, 'applyPoints'])->name('shop.checkout.points');
Route::delete('/thanh-toan/diem-thuong', [CheckoutController::class, 'removePoints'])->name('shop.checkout.points.remove');
Route::get('/dat-hang-thanh-cong/{orderNumber}', [CheckoutController::class, 'success'])->name('shop.order.success');

// Thanh toán trực tuyến (mô phỏng + callback cổng thật)
Route::get('/thanh-toan/mo-phong/{orderNumber}', [\App\Http\Controllers\Shop\PaymentController::class, 'mock'])->name('payment.mock');
Route::post('/thanh-toan/mo-phong/{orderNumber}', [\App\Http\Controllers\Shop\PaymentController::class, 'mockConfirm'])->name('payment.mock.confirm');
Route::get('/thanh-toan/ket-qua/{gateway}', [\App\Http\Controllers\Shop\PaymentController::class, 'return'])->name('payment.return');

// Flash sale + Combo
Route::get('/flash-sale', [FlashSaleController::class, 'index'])->name('shop.flash-sale');
Route::get('/combo', [ComboController::class, 'index'])->name('shop.combo');
Route::get('/combo/{combo:slug}', [ComboController::class, 'show'])->name('shop.combo.show');
Route::post('/combo/{combo:slug}/them-gio', [ComboController::class, 'addToCart'])->name('shop.combo.add');

// Tra cứu đơn công khai
Route::get('/tra-cuu-don', [OrderController::class, 'trackForm'])->name('shop.track');
Route::post('/tra-cuu-don', [OrderController::class, 'track'])->name('shop.track.submit');

// Hướng dẫn chọn size
Route::get('/huong-dan-chon-size', [SizeGuideController::class, 'index'])->name('shop.size-guide');

// AI Chatbot
Route::post('/chatbot/hoi', [\App\Http\Controllers\Shop\ChatbotController::class, 'chat'])->name('shop.chatbot');

// Blog (SEO)
Route::get('/blog', [BlogController::class, 'index'])->name('shop.blog');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('shop.blog.show');

// Danh sách quà tặng công khai (registry) — không cần đăng nhập
Route::get('/registry/{token}', [WishlistController::class, 'publicShow'])->name('shop.registry.public');

// Bản tin (newsletter)
Route::post('/newsletter/dang-ky', [\App\Http\Controllers\Shop\NewsletterController::class, 'subscribe'])->name('shop.newsletter.subscribe');
Route::get('/newsletter/huy/{token}', [\App\Http\Controllers\Shop\NewsletterController::class, 'unsubscribe'])->name('shop.newsletter.unsubscribe');

// Báo khi có hàng lại
Route::post('/san-pham/{product:slug}/bao-hang-ve', [CatalogController::class, 'backInStock'])->name('shop.product.restock-notify');

// Bật/tắt yêu thích: cho phép cả khách chưa đăng nhập (sẽ chuyển tới trang đăng nhập)
Route::post('/yeu-thich/toggle', [WishlistController::class, 'toggle'])
    ->middleware('auth')->name('shop.wishlist.toggle');

/*
|--------------------------------------------------------------------------
| Khu vực tài khoản khách (yêu cầu đăng nhập)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('shop.account.orders'))->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Đơn hàng
    Route::get('/tai-khoan/don-hang', [OrderController::class, 'index'])->name('shop.account.orders');
    Route::get('/tai-khoan/don-hang/{order}', [OrderController::class, 'show'])->name('shop.account.order');
    Route::post('/tai-khoan/don-hang/{order}/mua-lai', [OrderController::class, 'reorder'])->name('shop.order.reorder');

    // Sổ địa chỉ
    Route::get('/tai-khoan/dia-chi', [AddressController::class, 'index'])->name('shop.account.addresses');
    Route::post('/tai-khoan/dia-chi', [AddressController::class, 'store'])->name('shop.account.addresses.store');
    Route::patch('/tai-khoan/dia-chi/{address}', [AddressController::class, 'update'])->name('shop.account.addresses.update');
    Route::delete('/tai-khoan/dia-chi/{address}', [AddressController::class, 'destroy'])->name('shop.account.addresses.destroy');

    // Yêu thích + danh sách quà tặng (registry)
    Route::get('/tai-khoan/yeu-thich', [WishlistController::class, 'index'])->name('shop.account.wishlist');
    Route::post('/tai-khoan/yeu-thich/them', [WishlistController::class, 'addItem'])->name('shop.wishlist.add');
    Route::delete('/tai-khoan/yeu-thich/item/{item}', [WishlistController::class, 'removeItem'])->name('shop.wishlist.item.remove');
    Route::post('/tai-khoan/registry', [WishlistController::class, 'storeRegistry'])->name('shop.registry.store');
    Route::delete('/tai-khoan/registry/{wishlist}', [WishlistController::class, 'destroyRegistry'])->name('shop.registry.destroy');

    // Hồ sơ bé + gợi ý theo giai đoạn
    Route::get('/tai-khoan/be-cua-toi', [BabyProfileController::class, 'index'])->name('shop.account.babies');
    Route::post('/tai-khoan/be-cua-toi', [BabyProfileController::class, 'store'])->name('shop.account.babies.store');
    Route::patch('/tai-khoan/be-cua-toi/{baby}', [BabyProfileController::class, 'update'])->name('shop.account.babies.update');
    Route::delete('/tai-khoan/be-cua-toi/{baby}', [BabyProfileController::class, 'destroy'])->name('shop.account.babies.destroy');
    Route::get('/tai-khoan/be-cua-toi/{baby}/goi-y', [BabyProfileController::class, 'recommendations'])->name('shop.account.babies.recommendations');

    // Điểm thưởng & hạng thành viên
    Route::get('/tai-khoan/diem-thuong', [\App\Http\Controllers\Shop\LoyaltyController::class, 'index'])->name('shop.account.loyalty');

    // Tiếp thị liên kết (affiliate)
    Route::get('/tai-khoan/affiliate', [AffiliateController::class, 'index'])->name('shop.account.affiliate');
    Route::post('/tai-khoan/affiliate/dang-ky', [AffiliateController::class, 'register'])->name('shop.account.affiliate.register');

    // Giao hàng định kỳ (subscription)
    Route::get('/tai-khoan/dinh-ky', [SubscriptionController::class, 'index'])->name('shop.account.subscriptions');
    Route::post('/tai-khoan/dinh-ky', [SubscriptionController::class, 'store'])->name('shop.account.subscriptions.store');
    Route::patch('/tai-khoan/dinh-ky/{subscription}', [SubscriptionController::class, 'update'])->name('shop.account.subscriptions.update');
    Route::delete('/tai-khoan/dinh-ky/{subscription}', [SubscriptionController::class, 'destroy'])->name('shop.account.subscriptions.destroy');
});

/*
|--------------------------------------------------------------------------
| Đăng nhập qua SĐT (OTP) + mạng xã hội
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap/otp', [\App\Http\Controllers\Auth\PhoneLoginController::class, 'showForm'])->name('phone.login');
    Route::post('/dang-nhap/otp', [\App\Http\Controllers\Auth\PhoneLoginController::class, 'requestOtp'])->name('phone.login.request');
    Route::get('/dang-nhap/otp/xac-thuc', [\App\Http\Controllers\Auth\PhoneLoginController::class, 'verifyForm'])->name('phone.verify.form');
    Route::post('/dang-nhap/otp/xac-thuc', [\App\Http\Controllers\Auth\PhoneLoginController::class, 'verify'])->name('phone.verify');

    Route::get('/dang-nhap/{provider}/redirect', [\App\Http\Controllers\Auth\SocialAuthController::class, 'redirect'])->name('social.redirect');
    Route::get('/dang-nhap/{provider}/callback', [\App\Http\Controllers\Auth\SocialAuthController::class, 'callback'])->name('social.callback');
});

require __DIR__.'/auth.php';
