@extends('shop.layouts.app')
@section('title', $activeCategory ? $activeCategory->name.' — Blog' : 'Blog Mẹ & Bé')
@section('meta_description', 'Cẩm nang chăm sóc mẹ và bé: dinh dưỡng, sức khỏe, mẹo hay cho cha mẹ.')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8">
    <nav class="text-sm text-gray-500 mb-4">
        <a href="{{ route('shop.home') }}" class="hover:text-pink-500">Trang chủ</a>
        <span class="mx-1">/</span><span class="text-gray-700">Blog</span>
    </nav>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">📝 Cẩm nang Mẹ & Bé</h1>
            <p class="mt-1 text-gray-600">Kiến thức chăm sóc, nuôi dạy và đồng hành cùng bé yêu.</p>
        </div>
        <form action="{{ route('shop.blog') }}" method="GET" class="relative">
            <input type="text" name="q" value="{{ $keyword }}" placeholder="Tìm bài viết…"
                   class="rounded-full border-gray-200 bg-gray-50 pl-4 pr-10 py-2 text-sm focus:border-pink-300 focus:ring-pink-200">
            <button class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400">🔍</button>
        </form>
    </div>

    {{-- Category chips --}}
    <div class="mt-5 flex flex-wrap gap-2">
        <a href="{{ route('shop.blog') }}"
           class="px-3 py-1.5 rounded-full text-sm {{ !$activeCategory ? 'bg-pink-500 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-pink-50' }}">
            Tất cả
        </a>
        @foreach ($categories as $cat)
            <a href="{{ route('shop.blog', ['danh-muc' => $cat->slug]) }}"
               class="px-3 py-1.5 rounded-full text-sm {{ $activeCategory && $activeCategory->id === $cat->id ? 'bg-pink-500 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-pink-50' }}">
                {{ $cat->name }} <span class="text-xs opacity-70">({{ $cat->posts_count }})</span>
            </a>
        @endforeach
    </div>

    {{-- Posts grid --}}
    <div class="mt-6 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($posts as $post)
            <article class="bg-white rounded-2xl border border-gray-100 overflow-hidden hover:shadow-md transition flex flex-col">
                <a href="{{ route('shop.blog.show', $post->slug) }}" class="block aspect-[16/9] bg-gray-50 overflow-hidden">
                    <img src="{{ $post->cover_image ? asset('storage/'.$post->cover_image) : 'https://images.unsplash.com/photo-1476275466078-4007374efbbe?w=480&h=270&fit=crop&auto=format' }}"
                         alt="{{ $post->title }}" class="w-full h-full object-cover hover:scale-105 transition">
                </a>
                <div class="p-4 flex flex-col flex-1">
                    @if ($post->category)
                        <span class="text-xs text-pink-500 font-semibold">{{ $post->category->name }}</span>
                    @endif
                    <a href="{{ route('shop.blog.show', $post->slug) }}" class="mt-1 font-bold text-gray-800 line-clamp-2 hover:text-pink-500">
                        {{ $post->title }}
                    </a>
                    <p class="mt-2 text-sm text-gray-500 line-clamp-3 flex-1">{{ $post->excerpt }}</p>
                    <div class="mt-3 text-xs text-gray-400 flex items-center gap-2">
                        <span>{{ optional($post->published_at)->format('d/m/Y') }}</span>
                        <span>·</span>
                        <span>{{ $post->reading_minutes }} phút đọc</span>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-gray-100 p-10 text-center text-gray-400">
                Chưa có bài viết nào.
            </div>
        @endforelse
    </div>

    <div class="mt-8">{{ $posts->links() }}</div>
</div>
@endsection
