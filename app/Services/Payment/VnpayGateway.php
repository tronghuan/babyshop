<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Adapter VNPay thật (bật khi có VNPAY_TMN_CODE + VNPAY_HASH_SECRET).
 * Ký HMAC-SHA512 theo chuẩn VNPay.
 */
class VnpayGateway implements PaymentGateway
{
    public function __construct(
        private string $tmnCode,
        private string $hashSecret,
        private string $payUrl,
    ) {
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function pay(Order $order): string
    {
        $data = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => $this->tmnCode,
            'vnp_Amount' => (int) round($order->total * 100),
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => $order->order_number,
            'vnp_OrderInfo' => 'Thanh toan don ' . $order->order_number,
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => route('payment.return', ['gateway' => 'vnpay']),
            'vnp_IpAddr' => request()->ip() ?? '127.0.0.1',
            'vnp_CreateDate' => now()->format('YmdHis'),
        ];
        ksort($data);

        $hashData = collect($data)->map(fn ($v, $k) => urlencode($k) . '=' . urlencode($v))->implode('&');
        $secureHash = hash_hmac('sha512', $hashData, $this->hashSecret);

        return $this->payUrl . '?' . $hashData . '&vnp_SecureHash=' . $secureHash;
    }

    public function handleReturn(Request $request): PaymentResult
    {
        $params = $request->except(['vnp_SecureHash', 'vnp_SecureHashType', 'gateway']);
        ksort($params);
        $hashData = collect($params)->map(fn ($v, $k) => urlencode($k) . '=' . urlencode($v))->implode('&');
        $expected = hash_hmac('sha512', $hashData, $this->hashSecret);

        $validSignature = hash_equals($expected, (string) $request->input('vnp_SecureHash'));
        $success = $validSignature && $request->input('vnp_ResponseCode') === '00';

        return new PaymentResult(
            orderNumber: (string) $request->input('vnp_TxnRef'),
            success: $success,
            transactionId: $request->input('vnp_TransactionNo'),
            message: $validSignature ? null : 'Chữ ký không hợp lệ',
        );
    }
}
