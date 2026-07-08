<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Babyshop')) — Mẹ & Bé</title>
    <meta name="description" content="@yield('meta_description', 'Cửa hàng Mẹ & Bé - đồ dùng, thời trang, dinh dưỡng cho bé yêu.')">
    @yield('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-pink-50/40 text-gray-800 antialiased flex flex-col">
    @include('shop.partials.header')

    <main class="flex-1">
        @if (session('success'))
            <div class="max-w-7xl mx-auto px-4 mt-4">
                <div class="rounded-lg bg-green-100 text-green-800 px-4 py-3 text-sm">{{ session('success') }}</div>
            </div>
        @endif
        @if (session('error'))
            <div class="max-w-7xl mx-auto px-4 mt-4">
                <div class="rounded-lg bg-red-100 text-red-800 px-4 py-3 text-sm">{{ session('error') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    @include('shop.partials.footer')
    @include('shop.partials.chatbot')
</body>
</html>
