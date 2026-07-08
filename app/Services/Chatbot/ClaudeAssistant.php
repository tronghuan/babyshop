<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Trợ lý dùng Claude API thật (khi có ANTHROPIC_API_KEY).
 * RAG: nhồi ngữ cảnh blog/sản phẩm/đơn/size vào system prompt; nếu lỗi thì fallback bản mock.
 *
 * Ghi chú: gọi qua HTTP để chạy được ngay không cần cài SDK. Có thể thay bằng
 * gói chính thức `anthropic-ai/sdk` (composer require) khi triển khai thật.
 */
class ClaudeAssistant implements ChatbotAssistant
{
    public function __construct(
        private KnowledgeService $knowledge,
        private MockAssistant $fallback,
    ) {
    }

    public function reply(string $message, array $history = []): ChatReply
    {
        $intent = $this->knowledge->detectIntent($message);
        [$context, $sources, $tags] = $this->gatherContext($intent, $message);

        $config = config('services.anthropic');

        try {
            $response = Http::withHeaders([
                'x-api-key' => $config['api_key'],
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(30)->post(rtrim($config['base_url'], '/') . '/v1/messages', [
                'model' => $config['model'],
                'max_tokens' => 1024,
                'system' => $this->systemPrompt($context),
                'messages' => $this->buildMessages($history, $message),
            ]);

            if (! $response->successful()) {
                Log::warning('Claude API lỗi', ['status' => $response->status(), 'body' => $response->body()]);
                return $this->fallbackReply($message, $sources, $tags);
            }

            $data = $response->json();
            if (($data['stop_reason'] ?? null) === 'refusal') {
                return new ChatReply('Xin lỗi, mình chưa hỗ trợ được yêu cầu này. Bạn thử hỏi về sản phẩm, size hoặc đơn hàng nhé.', $intent, $sources, $tags);
            }

            $text = collect($data['content'] ?? [])
                ->where('type', 'text')->pluck('text')->implode("\n");

            if (trim($text) === '') {
                return $this->fallbackReply($message, $sources, $tags);
            }

            return new ChatReply($text, $intent, $sources, $tags);
        } catch (\Throwable $e) {
            Log::warning('Claude API exception: ' . $e->getMessage());
            return $this->fallbackReply($message, $sources, $tags);
        }
    }

    private function fallbackReply(string $message, array $sources, array $tags): ChatReply
    {
        $r = $this->fallback->reply($message);
        // Giữ nguồn/tag đã grounding nếu bản mock không có
        return new ChatReply($r->text, $r->intent, $r->sources ?: $sources, $r->tags ?: $tags);
    }

    /** @return array{0:string,1:array,2:array} [context, sources, tags] */
    private function gatherContext(string $intent, string $message): array
    {
        $context = '';
        $sources = [];
        $tags = ["intent:{$intent}"];

        if ($intent === 'order_lookup' && ($num = $this->knowledge->extractOrderNumber($message))) {
            $order = $this->knowledge->lookupOrder($num);
            if ($order) {
                $status = \App\Models\Order::STATUSES[$order->status] ?? $order->status;
                $context .= "ĐƠN HÀNG {$order->order_number}: trạng thái {$status}, tổng "
                    . number_format((float) $order->total, 0, ',', '.') . "đ"
                    . ($order->tracking_code ? ", vận đơn {$order->tracking_code}" : '') . ".\n";
                $sources[] = ['type' => 'order', 'label' => 'Đơn ' . $order->order_number, 'url' => route('shop.order.success', $order->order_number)];
            }
        }

        if (in_array($intent, ['product', 'size'], true)) {
            foreach ($this->knowledge->searchProducts($message) as $p) {
                $context .= "SẢN PHẨM: {$p->name} — " . number_format($p->effective_price, 0, ',', '.') . "đ.\n";
                $sources[] = ['type' => 'product', 'label' => $p->name, 'url' => route('shop.product', $p->slug)];
            }
        }

        if ($intent === 'size') {
            foreach ($this->knowledge->sizeGuides() as $g) {
                $context .= "BẢNG SIZE: {$g->title} ({$g->gender_label}).\n";
            }
            $sources[] = ['type' => 'size-guide', 'label' => 'Hướng dẫn chọn size', 'url' => route('shop.size-guide')];
        }

        if ($intent === 'blog') {
            foreach ($this->knowledge->retrieveBlog($message) as $post) {
                $context .= "BÀI VIẾT: {$post->title}. {$post->excerpt}\n";
                $sources[] = ['type' => 'blog', 'label' => $post->title, 'url' => route('shop.blog.show', $post->slug)];
            }
        }

        return [$context, $sources, $tags];
    }

    private function systemPrompt(string $context): string
    {
        return <<<SYS
Bạn là trợ lý bán hàng của Babyshop — cửa hàng Mẹ & Bé tại Việt Nam.
Trả lời bằng tiếng Việt, thân thiện, ngắn gọn, chính xác. Chỉ dựa trên NGỮ CẢNH được cung cấp;
nếu không có thông tin, hãy nói bạn chưa rõ và mời khách để lại câu hỏi cho nhân viên.
Không bịa giá, tồn kho hay trạng thái đơn. Không tư vấn y tế thay bác sĩ.

NGỮ CẢNH:
{$context}
SYS;
    }

    private function buildMessages(array $history, string $message): array
    {
        $messages = [];
        foreach ($history as $h) {
            $role = ($h['role'] ?? 'user') === 'assistant' ? 'assistant' : 'user';
            $messages[] = ['role' => $role, 'content' => (string) ($h['content'] ?? '')];
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        return $messages;
    }
}
