<?php

namespace App\Services\Chatbot;

use App\Models\Order;

/**
 * Trợ lý AI GIẢ LẬP — trả lời theo luật + dữ liệu thật (blog/sản phẩm/đơn),
 * chạy được ngay khi chưa cắm ANTHROPIC_API_KEY. Cùng nguồn tri thức với bản Claude thật.
 */
class MockAssistant implements ChatbotAssistant
{
    public function __construct(private KnowledgeService $knowledge)
    {
    }

    public function reply(string $message, array $history = []): ChatReply
    {
        $intent = $this->knowledge->detectIntent($message);

        return match ($intent) {
            'greeting' => new ChatReply(
                'Xin chào 👋 Mình là trợ lý Babyshop. Mình có thể tư vấn sản phẩm, chọn size cho bé, tra cứu đơn hàng và giải đáp kiến thức chăm bé. Bạn cần giúp gì ạ?',
                'greeting',
            ),
            'order_lookup' => $this->orderReply($message),
            'size' => $this->sizeReply(),
            'product' => $this->productReply($message),
            default => $this->blogReply($message),
        };
    }

    private function orderReply(string $message): ChatReply
    {
        $orderNumber = $this->knowledge->extractOrderNumber($message);
        if (! $orderNumber) {
            return new ChatReply(
                'Bạn vui lòng cho mình mã đơn hàng (dạng BS + số, ví dụ BS260708ABC123) để mình kiểm tra giúp nhé.',
                'order_lookup',
            );
        }

        $order = $this->knowledge->lookupOrder($orderNumber);
        if (! $order) {
            return new ChatReply("Mình không tìm thấy đơn hàng {$orderNumber}. Bạn kiểm tra lại mã giúp mình nhé.", 'order_lookup');
        }

        $status = Order::STATUSES[$order->status] ?? $order->status;
        $total = number_format((float) $order->total, 0, ',', '.') . ' ₫';
        $text = "Đơn {$order->order_number}: trạng thái **{$status}**, tổng tiền {$total}."
            . ($order->tracking_code ? " Mã vận đơn: {$order->tracking_code}." : '');

        return new ChatReply($text, 'order_lookup', [[
            'type' => 'order', 'label' => 'Theo dõi đơn ' . $order->order_number,
            'url' => route('shop.order.success', $order->order_number),
        ]], ['order:' . $order->status]);
    }

    private function sizeReply(): ChatReply
    {
        $guides = $this->knowledge->sizeGuides();
        $text = 'Để chọn size chuẩn, bạn dựa vào chiều cao & cân nặng của bé nhé. ';
        if ($guides->isNotEmpty()) {
            $text .= 'Mình gợi ý xem bảng size chi tiết: ' . $guides->pluck('title')->take(3)->implode(', ') . '.';
        }
        $sources = [['type' => 'size-guide', 'label' => 'Hướng dẫn chọn size', 'url' => route('shop.size-guide')]];

        return new ChatReply($text, 'size', $sources, ['topic:size']);
    }

    private function productReply(string $message): ChatReply
    {
        $products = $this->knowledge->searchProducts($message);
        if ($products->isEmpty()) {
            return new ChatReply('Bạn muốn tìm loại sản phẩm nào ạ (tã bỉm, sữa, quần áo, đồ chơi...)? Mình sẽ gợi ý sản phẩm phù hợp.', 'product', [], ['topic:product']);
        }

        $lines = $products->map(fn ($p) => '• ' . $p->name . ' — ' . number_format($p->effective_price, 0, ',', '.') . ' ₫')->implode("\n");
        $sources = $products->map(fn ($p) => [
            'type' => 'product', 'label' => $p->name, 'url' => route('shop.product', $p->slug),
        ])->all();

        return new ChatReply("Mình tìm được vài sản phẩm phù hợp:\n{$lines}", 'product', $sources,
            ['topic:product'] + $products->pluck('category_id')->map(fn ($id) => "cat:{$id}")->all());
    }

    private function blogReply(string $message): ChatReply
    {
        $posts = $this->knowledge->retrieveBlog($message);
        if ($posts->isEmpty()) {
            return new ChatReply('Mình chưa có bài viết phù hợp cho câu hỏi này. Bạn thử hỏi cụ thể hơn, hoặc để lại câu hỏi để đội ngũ Babyshop hỗ trợ nhé.', 'blog', [], ['topic:blog']);
        }

        $top = $posts->first();
        $text = "Theo cẩm nang Babyshop: {$top->title}. {$top->excerpt} Bạn có thể đọc thêm các bài liên quan bên dưới nhé.";
        $sources = $posts->map(fn ($p) => [
            'type' => 'blog', 'label' => $p->title, 'url' => route('shop.blog.show', $p->slug),
        ])->all();

        return new ChatReply($text, 'blog', $sources, ['topic:blog']);
    }
}
