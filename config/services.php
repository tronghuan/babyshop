<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tích hợp bên thứ ba (Giai đoạn 6)
    | Để trống khóa → dùng bản MOCK (chạy được ngay). Cắm khóa thật để bật.
    |--------------------------------------------------------------------------
    */

    // Cổng thanh toán
    'vnpay' => [
        'tmn_code'    => env('VNPAY_TMN_CODE'),
        'hash_secret' => env('VNPAY_HASH_SECRET'),
        'url'         => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
    ],
    'momo' => [
        'partner_code' => env('MOMO_PARTNER_CODE'),
        'access_key'   => env('MOMO_ACCESS_KEY'),
        'secret_key'   => env('MOMO_SECRET_KEY'),
    ],
    'zalopay' => [
        'app_id'  => env('ZALOPAY_APP_ID'),
        'key1'    => env('ZALOPAY_KEY1'),
        'key2'    => env('ZALOPAY_KEY2'),
    ],

    // Hãng vận chuyển
    'ghn' => [
        'token'   => env('GHN_TOKEN'),
        'shop_id' => env('GHN_SHOP_ID'),
    ],
    'ghtk' => [
        'token' => env('GHTK_TOKEN'),
    ],

    // SMS OTP
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),   // log = mock
        'api_key' => env('SMS_API_KEY'),
    ],

    // AI Chatbot (Claude API). Để trống ANTHROPIC_API_KEY → dùng bản MOCK (heuristic).
    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model'   => env('ANTHROPIC_MODEL', 'claude-opus-4-8'),
        'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
    ],

    // Đăng nhập mạng xã hội
    'google' => [
        'client_id'     => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect'      => '/dang-nhap/google/callback',
    ],
    'facebook' => [
        'client_id'     => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect'      => '/dang-nhap/facebook/callback',
    ],

];
