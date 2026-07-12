# VNPay PHP/Laravel Starter (Copy-Paste)

Tai lieu nay la bo mau co the copy-paste nhanh cho du an Laravel moi.

## 1) .env

```env
VNPAY_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html
VNPAY_TMN_CODE=YOUR_TMN_CODE
VNPAY_HASH_SECRET=YOUR_HASH_SECRET
VNPAY_RETURN_URL=https://your-backend-domain/api/payment/vnpay/return
FRONTEND_URL=https://your-frontend-domain
```

## 2) config/services.php

```php
<?php

return [
    // ...

    'vnpay' => [
        'url'         => env('VNPAY_URL'),
        'tmn_code'    => env('VNPAY_TMN_CODE'),
        'hash_secret' => env('VNPAY_HASH_SECRET'),
        'return_url'  => env('VNPAY_RETURN_URL'),
    ],
];
```

## 3) Migration fields cho bang orders

```php
$table->string('order_code')->unique();
$table->decimal('final_amount', 12, 2);
$table->enum('payment_method', ['cod', 'vnpay', 'bank_transfer'])->default('cod');
$table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');
$table->string('vnpay_txn_ref')->nullable()->index();
$table->enum('status', ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'])->default('pending');
```

## 4) Order model fillable (tham khao)

```php
protected $fillable = [
    'user_id',
    'order_code',
    'final_amount',
    'payment_method',
    'payment_status',
    'vnpay_txn_ref',
    'status',
];
```

## 5) Routes

Them vao routes/api.php:

```php
use App\Http\Controllers\Api\Payment\VNPayController;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/payment/vnpay/create', [VNPayController::class, 'create']);
});

Route::match(['get', 'post'], '/payment/vnpay/callback', [VNPayController::class, 'callback']);
Route::match(['get', 'post'], '/payment/vnpay/ipn',      [VNPayController::class, 'callback']);
Route::match(['get', 'post'], '/payment/vnpay/return',   [VNPayController::class, 'return']);
```

## 6) Controller day du

Tao file app/Http/Controllers/Api/Payment/VNPayController.php:

```php
<?php

namespace App\Http\Controllers\Api\Payment;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class VNPayController extends Controller
{
    private string $vnpUrl;
    private string $tmnCode;
    private string $hashSecret;
    private string $returnUrl;

    public function __construct()
    {
        $this->vnpUrl     = config('services.vnpay.url', env('VNPAY_URL'));
        $this->tmnCode    = config('services.vnpay.tmn_code', env('VNPAY_TMN_CODE'));
        $this->hashSecret = config('services.vnpay.hash_secret', env('VNPAY_HASH_SECRET'));
        $this->returnUrl  = config('services.vnpay.return_url', env('VNPAY_RETURN_URL'));
    }

    public function create(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
        ]);

        $order = Order::query()
            ->where('id', $request->integer('order_id'))
            ->where('user_id', auth()->id())
            ->where('payment_method', 'vnpay')
            ->where('payment_status', 'unpaid')
            ->firstOrFail();

        $txnRef = $order->order_code . '_' . time();
        $amount = (int) round(((float) $order->final_amount) * 100);

        $inputData = [
            'vnp_Version'    => '2.1.0',
            'vnp_TmnCode'    => $this->tmnCode,
            'vnp_Amount'     => $amount,
            'vnp_Command'    => 'pay',
            'vnp_CreateDate' => now()->format('YmdHis'),
            'vnp_CurrCode'   => 'VND',
            'vnp_IpAddr'     => $request->ip(),
            'vnp_Locale'     => 'vn',
            'vnp_OrderInfo'  => 'Thanh toan don hang ' . $order->order_code,
            'vnp_OrderType'  => 'other',
            'vnp_ReturnUrl'  => $this->returnUrl,
            'vnp_TxnRef'     => $txnRef,
        ];

        ksort($inputData);
        $query = http_build_query($inputData);
        $secureHash = hash_hmac('sha512', $query, $this->hashSecret);
        $paymentUrl = $this->vnpUrl . '?' . $query . '&vnp_SecureHash=' . $secureHash;

        $order->update([
            'vnpay_txn_ref' => $txnRef,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tao URL thanh toan VNPay thanh cong',
            'data'    => [
                'payment_url' => $paymentUrl,
                'txn_ref'     => $txnRef,
            ],
        ]);
    }

    public function callback(Request $request)
    {
        $result = $this->handleVnpayResult($request);

        return response()->json([
            'RspCode' => $result['ipn_code'],
            'Message' => $result['message'],
        ]);
    }

    public function return(Request $request)
    {
        $result = $this->handleVnpayResult($request);
        $frontendUrl = rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/');
        $orderCode = $result['order_code'] ?? '';

        if (!$result['success']) {
            return redirect($frontendUrl . '/payment/failed?order=' . urlencode($orderCode) . '&code=' . urlencode($result['code'] ?? '99'));
        }

        return redirect($frontendUrl . '/payment/success?order=' . urlencode($orderCode));
    }

    private function handleVnpayResult(Request $request): array
    {
        $inputData = $request->all();
        $secureHash = (string) ($inputData['vnp_SecureHash'] ?? '');

        unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);
        ksort($inputData);

        $query = http_build_query($inputData);
        $myHash = hash_hmac('sha512', $query, $this->hashSecret);

        if (!hash_equals($myHash, $secureHash)) {
            return [
                'success'   => false,
                'code'      => '97',
                'ipn_code'  => '97',
                'message'   => 'Invalid signature',
                'order_code'=> '',
            ];
        }

        $txnRef = (string) ($inputData['vnp_TxnRef'] ?? '');
        $responseCode = (string) ($inputData['vnp_ResponseCode'] ?? '');
        $transactionStatus = (string) ($inputData['vnp_TransactionStatus'] ?? $responseCode);
        $orderCode = explode('_', $txnRef)[0] ?? '';

        $order = Order::query()->where('order_code', $orderCode)->first();
        if (!$order) {
            return [
                'success'   => false,
                'code'      => '01',
                'ipn_code'  => '01',
                'message'   => 'Order not found',
                'order_code'=> $orderCode,
            ];
        }

        if ((string) $order->vnpay_txn_ref !== $txnRef) {
            return [
                'success'   => false,
                'code'      => '02',
                'ipn_code'  => '02',
                'message'   => 'TxnRef mismatch',
                'order_code'=> $orderCode,
            ];
        }

        $paidAmount = (int) ($inputData['vnp_Amount'] ?? 0);
        $expectedAmount = (int) round(((float) $order->final_amount) * 100);

        if ($paidAmount !== $expectedAmount) {
            return [
                'success'   => false,
                'code'      => '04',
                'ipn_code'  => '04',
                'message'   => 'Invalid amount',
                'order_code'=> $orderCode,
            ];
        }

        if ($responseCode === '00' && $transactionStatus === '00') {
            if ($order->payment_status !== 'paid') {
                $order->update([
                    'payment_status' => 'paid',
                    'status'         => 'confirmed',
                ]);
            }

            return [
                'success'   => true,
                'code'      => '00',
                'ipn_code'  => '00',
                'message'   => 'Confirm Success',
                'order_code'=> $orderCode,
            ];
        }

        return [
            'success'   => false,
            'code'      => $responseCode !== '' ? $responseCode : '99',
            'ipn_code'  => '00',
            'message'   => 'Payment failed or cancelled',
            'order_code'=> $orderCode,
        ];
    }
}
```

## 7) Frontend mau goi API

```js
// 1) Tao order
const orderRes = await api.post('/orders', {
  shipping_name,
  shipping_phone,
  shipping_address,
  shipping_city,
  payment_method: 'vnpay',
  note,
});

const order = orderRes.data.data;

// 2) Tao URL VNPay
const payRes = await api.post('/payment/vnpay/create', { order_id: order.id });

// 3) Redirect sang VNPay
window.location.href = payRes.data.data.payment_url;
```

## 8) Test cases toi thieu

1. Tao payment URL cho order hop le (unpaid, dung user, dung payment method).
2. Signature sai -> phai tra ma loi 97.
3. TxnRef khong khop -> loi 02.
4. Amount khong khop -> loi 04.
5. Thanh cong callback lan 1 -> update paid.
6. Callback lap lai lan 2 -> khong double update (idempotent).
7. Return URL khi fail -> redirect trang failed.
8. Return URL khi success -> redirect trang success.

## 9) Luu y go-live

- Chuyen sandbox sang production URL.
- Dung TMN code/hash secret production.
- Endpoint callback phai public internet va co HTTPS hop le.
- Ghi log callback de debug (khong log secret).
- Dung queue/event neu can xu ly sau thanh toan (gui mail, tao hoa don...).

## 10) Thong tin thanh toan cho dev (test)

Su dung thong tin duoi day de test nhanh tren moi truong sandbox:

- Ten: Nguyen Van A
- So the: 9704198526191432198
- Thoi han: 07/15
- Ngan hang: NCB

Luu y: Chi dung cho muc dich test/dev, khong dua thong tin nhay cam that vao tai lieu public.

---

Tip: Neu ban can minh co the tao them 1 ban "service class" tach rieng logic VNPay khoi controller de test don vi de hon.
