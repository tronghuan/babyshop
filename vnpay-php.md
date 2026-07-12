# VNPay Payment Flow (PHP/Laravel) - Reference

Tai lieu nay mo ta luong thanh toan VNPay theo kieu tich hop backend PHP/Laravel + frontend SPA (Vue/React), co the tai su dung cho du an khac.

## 1. Tong quan luong

1. User dat hang voi `payment_method = vnpay`.
2. Backend tao don hang o trang thai chua thanh toan (`payment_status = unpaid`).
3. Frontend goi API tao URL VNPay (`/payment/vnpay/create`).
4. Backend ky tham so VNPay bang HMAC SHA512, tra ve `payment_url`.
5. Frontend redirect user sang cong VNPay de thanh toan.
6. VNPay goi **IPN callback** (server-to-server) ve backend.
7. Backend xac minh chu ky, doi soat `txnRef`, so tien, ket qua giao dich.
8. Neu thanh cong: cap nhat don hang `payment_status = paid`, `status = confirmed`.
9. VNPay redirect user ve **return URL**; backend dieu huong ve trang success/failed tren frontend.

## 2. So do sequence

```mermaid
sequenceDiagram
    participant U as User
    participant FE as Frontend
    participant BE as Backend PHP/Laravel
    participant VN as VNPay
    participant DB as Database

    U->>FE: Chon VNPay va dat hang
    FE->>BE: POST /api/orders (payment_method=vnpay)
    BE->>DB: Tao order (unpaid)
    BE-->>FE: Tra ve order.id

    FE->>BE: POST /api/payment/vnpay/create {order_id}
    BE->>BE: Tao vnp_TxnRef, build params, sign HMAC
    BE->>DB: Luu vnpay_txn_ref
    BE-->>FE: Tra ve payment_url

    FE->>VN: Redirect den payment_url
    U->>VN: Thanh toan ATM/QR

    VN->>BE: IPN callback (server-to-server)
    BE->>BE: Verify secure hash + validate amount + txnRef
    BE->>DB: Update payment_status=paid, status=confirmed
    BE-->>VN: RspCode=00

    VN->>BE: Return URL (trinh duyet user)
    BE-->>FE: Redirect /payment/success hoac /payment/failed
```

## 3. Backend implementation checklist (PHP/Laravel)

### 3.1 Routes can co

- `POST /api/payment/vnpay/create`: tao URL thanh toan.
- `GET|POST /api/payment/vnpay/callback` (hoac `/ipn`): endpoint IPN.
- `GET|POST /api/payment/vnpay/return`: endpoint return cho user.

Vi du:

```php
Route::match(['get', 'post'], '/payment/vnpay/callback', [VNPayController::class, 'callback']);
Route::match(['get', 'post'], '/payment/vnpay/ipn',      [VNPayController::class, 'callback']);
Route::match(['get', 'post'], '/payment/vnpay/return',   [VNPayController::class, 'return']);
```

### 3.2 Tao payment URL

Khi tao URL thanh toan:

- Validate `order_id` thuoc user hien tai.
- Chi cho phep tao URL voi don `payment_status = unpaid`.
- Tao `vnp_TxnRef` duy nhat (goi y: `order_code_timestamp`).
- `vnp_Amount` phai la VND x100 (VNPay quy dinh don vi nho nhat).
- Sort params (`ksort`) truoc khi build query.
- Ky hash: `hash_hmac('sha512', $query, $hashSecret)`.
- Luu `vnpay_txn_ref` vao order de doi soat callback.

### 3.3 Xu ly callback/IPN (quan trong nhat)

Phai verify theo thu tu:

1. Xac minh chu ky (`vnp_SecureHash`).
2. Tim dung order theo `vnp_TxnRef`.
3. Kiem tra `vnpay_txn_ref` khop tuyet doi.
4. Kiem tra so tien callback == so tien order (`final_amount * 100`).
5. Kiem tra ma ket qua thanh cong:
   - `vnp_ResponseCode == '00'`
   - `vnp_TransactionStatus == '00'` (neu co)
6. Cap nhat order theo huong idempotent:
   - Neu da `paid` thi khong cap nhat lap lai.
7. Tra ve dung `RspCode` cho VNPay.

## 4. Return URL vs IPN

- **IPN callback** moi la nguon su that de cap nhat trang thai thanh toan (server-to-server, dang tin cay hon).
- **Return URL** chu yeu de dieu huong UX cho nguoi dung (success/failed page).
- Khong nen chi dua vao return URL de danh dau da thanh toan.

## 5. Cac bien moi truong can cau hinh

```env
VNPAY_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html
VNPAY_TMN_CODE=YOUR_TMN_CODE
VNPAY_HASH_SECRET=YOUR_HASH_SECRET
VNPAY_RETURN_URL=https://your-backend-domain/api/payment/vnpay/return
FRONTEND_URL=https://your-frontend-domain
```

Va map trong `config/services.php`:

```php
'vnpay' => [
    'url'         => env('VNPAY_URL'),
    'tmn_code'    => env('VNPAY_TMN_CODE'),
    'hash_secret' => env('VNPAY_HASH_SECRET'),
    'return_url'  => env('VNPAY_RETURN_URL'),
],
```

## 6. Mau pseudo-code cho controller

```php
public function create(Request $request)
{
    // 1) Validate order
    // 2) Build VNPay params
    // 3) ksort + http_build_query
    // 4) secure hash sha512
    // 5) save txn_ref to order
    // 6) return payment_url
}

public function callback(Request $request)
{
    // 1) verify signature
    // 2) find order by txnRef
    // 3) validate txnRef + amount
    // 4) if success => mark paid
    // 5) return RspCode/Message for VNPay
}

public function return(Request $request)
{
    // Co the goi chung ham xu ly voi callback
    // sau do redirect frontend success/failed
}
```

## 7. Best practices

- Dung so tien integer cho toan bo pipeline thanh toan.
- Lam IPN idempotent de tranh double update khi VNPay retry callback.
- Log day du payload callback de de debug (an thong tin nhay cam).
- Them timeout/retry strategy cho frontend khi tao payment URL.
- Neu thanh toan that bai, cho phep user tao lai payment URL cho cung order (neu policy cho phep).
- Viet test cho cac case: signature sai, sai amount, sai txnRef, callback lap, thanh cong.

## 8. Mapping status goi y

- Truoc thanh toan:
  - `payment_status = unpaid`
  - `status = pending`
- Thanh toan thanh cong:
  - `payment_status = paid`
  - `status = confirmed`
- Thanh toan that bai/huy:
  - `payment_status = unpaid` (hoac `failed` neu co enum rieng)
  - `status` giu nguyen hoac dat `cancelled` theo nghiep vu

## 9. Danh sach kiem tra nhanh truoc khi go-live

- Da doi URL sandbox -> production.
- Da cap nhat TMN code + hash secret production.
- Return URL public truy cap duoc tu internet.
- HTTPS hop le cho ca frontend/backend.
- Da test callback khi user dong tab, mat mang, huy giao dich.
- Da co monitor/log canh bao callback loi.

---

Tai lieu nay la khung tham khao chung. Khi tai su dung, hay doi endpoint, domain, status mapping va quy tac nghiep vu theo du an cu the.
