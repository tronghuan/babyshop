<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $query = BlogPost::published()->with(['category', 'author'])->latest('published_at');

        $activeCategory = null;
        if ($slug = $request->input('danh-muc')) {
            $activeCategory = BlogCategory::where('slug', $slug)->first();
            if ($activeCategory) {
                $query->where('blog_category_id', $activeCategory->id);
            }
        }

        if ($keyword = trim((string) $request->input('q', ''))) {
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('excerpt', 'like', "%{$keyword}%");
            });
        }

        $posts = $query->paginate(9)->withQueryString();

        $categories = BlogCategory::active()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->orderBy('sort_order')->get();

        return view('shop.blog.index', [
            'posts' => $posts,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'keyword' => $keyword ?? '',
        ]);
    }

    public function show(BlogPost $post)
    {
        abort_unless($post->is_published, 404);

        $post->increment('view_count');
        $post->load(['category', 'author']);

        $related = BlogPost::published()
            ->where('blog_category_id', $post->blog_category_id)
            ->where('id', '!=', $post->id)
            ->latest('published_at')
            ->take(3)->get();

        return view('shop.blog.show', compact('post', 'related'));
    }
}
