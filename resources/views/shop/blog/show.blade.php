@extends('shop.layouts.app')
@section('title', $post->seo_title)
@section('meta_description', Str::limit(strip_tags($post->seo_description), 155))

@section('head')
    @php($cover = $post->cover_image ? asset('storage/'.$post->cover_image) : null)
    <link rel="canonical" href="{{ route('shop.blog.show', $post->slug) }}">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $post->seo_title }}">
    <meta property="og:description" content="{{ Str::limit(strip_tags($post->seo_description), 155) }}">
    <meta property="og:url" content="{{ route('shop.blog.show', $post->slug) }}">
    @if ($cover)<meta property="og:image" content="{{ $cover }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => strip_tags($post->seo_description),
        'image' => $cover,
        'datePublished' => optional($post->published_at)->toIso8601String(),
        'author' => ['@type' => 'Person', 'name' => $post->author->name ?? config('app.name')],
        'publisher' => ['@type' => 'Organization', 'name' => config('app.name')],
        'mainEntityOfPage' => route('shop.blog.show', $post->slug),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <nav class="text-sm text-gray-500 mb-4">
        <a href="{{ route('shop.home') }}" class="hover:text-pink-500">Trang chủ</a>
        <span class="mx-1">/</span>
        <a href="{{ route('shop.blog') }}" class="hover:text-pink-500">Blog</a>
        @if ($post->category)
            <span class="mx-1">/</span>
            <a href="{{ route('shop.blog', ['danh-muc' => $post->category->slug]) }}" class="hover:text-pink-500">{{ $post->category->name }}</a>
        @endif
    </nav>

    <article>
        @if ($post->category)
            <a href="{{ route('shop.blog', ['danh-muc' => $post->category->slug]) }}" class="text-sm text-pink-500 font-semibold">{{ $post->category->name }}</a>
        @endif
        <h1 class="mt-1 text-3xl font-bold text-gray-800 leading-tight">{{ $post->title }}</h1>
        <div class="mt-3 text-sm text-gray-400 flex flex-wrap items-center gap-2">
            @if ($post->author)<span>✍️ {{ $post->author->name }}</span><span>·</span>@endif
            <span>{{ optional($post->published_at)->format('d/m/Y') }}</span>
            <span>·</span>
            <span>{{ $post->reading_minutes }} phút đọc</span>
            <span>·</span>
            <span>👁 {{ number_format($post->view_count) }}</span>
        </div>

        @if ($post->cover_image)
            <img src="{{ asset('storage/'.$post->cover_image) }}" alt="{{ $post->title }}"
                 class="mt-5 w-full rounded-2xl border border-gray-100 object-cover">
        @endif

        @if ($post->excerpt)
            <p class="mt-5 text-lg text-gray-600 font-medium">{{ $post->excerpt }}</p>
        @endif

        <div class="prose max-w-none mt-5 text-gray-700">
            {!! $post->body !!}
        </div>

        @if (!empty($post->tags))
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach ($post->tags as $tag)
                    <span class="text-xs px-2 py-1 rounded-full bg-gray-100 text-gray-500">#{{ $tag }}</span>
                @endforeach
            </div>
        @endif
    </article>

    @if ($related->isNotEmpty())
        <div class="mt-10">
            <h2 class="text-lg font-bold text-gray-800 mb-4">Bài viết liên quan</h2>
            <div class="grid sm:grid-cols-3 gap-4">
                @foreach ($related as $rel)
                    <a href="{{ route('shop.blog.show', $rel->slug) }}" class="bg-white rounded-xl border border-gray-100 overflow-hidden hover:shadow-md transition">
                        <div class="aspect-[16/9] bg-gray-50 overflow-hidden">
                            <img src="{{ $rel->cover_image ? asset('storage/'.$rel->cover_image) : 'https://images.unsplash.com/photo-1476275466078-4007374efbbe?w=320&h=180&fit=crop&auto=format' }}" class="w-full h-full object-cover" alt="">
                        </div>
                        <div class="p-3 text-sm font-medium text-gray-700 line-clamp-2">{{ $rel->title }}</div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
