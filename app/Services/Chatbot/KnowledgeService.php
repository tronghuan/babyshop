<?php

namespace App\Services\Chatbot;

use App\Models\BlogPost;
use App\Models\Order;
use App\Models\Product;
use App\Models\SizeGuide;
use Illuminate\Support\Str;

/**
 * Nguồn tri thức cho chatbot: RAG trên blog + tra cứu sản phẩm/đơn hàng + nhận diện ý định.
 */
class KnowledgeService
{
    /** Nhận diện ý định của câu hỏi (heuristic, tiếng Việt). */
    public function detectIntent(string $message): string
    {
        $m = Str::lower($this->stripAccents($message));

        if (preg_match('/\b(bs\d{6}[a-z0-9]{6})\b/i', $message) || Str::contains($m, ['tra cuu don', 'don hang cua toi', 'kiem tra don', 'trang thai don', 'ma don'])) {
            return 'order_lookup';
        }
        if (Str::contains($m, ['size', 'co nao', 'chon co', 'kich co', 'may tuoi mac', 'cao bao nhieu', 'nang bao nhieu'])) {
            return 'size';
        }
        if (Str::contains($m, ['gia', 'mua', 'san pham', 'con hang', 'combo', 'khuyen mai', 'giam gia', 'ta', 'bim', 'sua', 'quan ao', 'do choi'])) {
            return 'product';
        }
        if (preg_match('/^\s*(xin chao|chao|hello|hi|alo)\b/', $m)) {
            return 'greeting';
        }
        return 'blog';   // mặc định: hỏi đáp kiến thức → tra blog
    }

    /** Trích mã đơn hàng nếu có trong câu hỏi. */
    public function extractOrderNumber(string $message): ?string
    {
        return preg_match('/\b(BS\d{6}[A-Z0-9]{6})\b/i', $message, $mt) ? strtoupper($mt[1]) : null;
    }

    /** RAG: các bài blog liên quan tới câu hỏi (theo từ khóa). */
    public function retrieveBlog(string $query, int $limit = 3)
    {
        $keywords = $this->keywords($query);

        return BlogPost::published()
            ->where(function ($q) use ($keywords, $query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('excerpt', 'like', "%{$query}%")
                    ->orWhere('body', 'like', "%{$query}%");
                foreach ($keywords as $kw) {
                    $q->orWhere('title', 'like', "%{$kw}%")
                        ->orWhere('excerpt', 'like', "%{$kw}%")
                        ->orWhere('body', 'like', "%{$kw}%");
                }
            })
            ->latest('published_at')
            ->take($limit)
            ->get();
    }

    /** Tìm sản phẩm liên quan. */
    public function searchProducts(string $query, int $limit = 4)
    {
        $keywords = $this->keywords($query);

        return Product::active()->with('variants')
            ->where(function ($q) use ($keywords, $query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('short_description', 'like', "%{$query}%");
                foreach ($keywords as $kw) {
                    $q->orWhere('name', 'like', "%{$kw}%");
                }
            })
            ->take($limit)
            ->get();
    }

    public function lookupOrder(string $orderNumber): ?Order
    {
        return Order::where('order_number', $orderNumber)->with('items')->first();
    }

    public function sizeGuides()
    {
        return SizeGuide::active()->orderBy('sort_order')->get();
    }

    /** Tách từ khóa (bỏ stopword ngắn). */
    private function keywords(string $query): array
    {
        $stop = ['co', 'khong', 'la', 'gi', 'cho', 'be', 'cua', 'toi', 'nao', 'the', 'va', 'muon', 'can', 'a', 'oi', 'shop'];

        return collect(preg_split('/\s+/', trim(Str::lower($query))))
            ->filter(fn ($w) => mb_strlen($w) >= 3 && ! in_array($this->stripAccents($w), $stop, true))
            ->take(6)
            ->values()->all();
    }

    private function stripAccents(string $str): string
    {
        $map = [
            'a' => 'áàảãạăắằẳẵặâấầẩẫậ',
            'd' => 'đ',
            'e' => 'éèẻẽẹêếềểễệ',
            'i' => 'íìỉĩị',
            'o' => 'óòỏõọôốồổỗộơớờởỡợ',
            'u' => 'úùủũụưứừửữự',
            'y' => 'ýỳỷỹỵ',
        ];
        $str = mb_strtolower($str);
        foreach ($map as $ascii => $accents) {
            $str = preg_replace('/[' . $accents . ']/u', $ascii, $str);
        }
        return $str;
    }
}
