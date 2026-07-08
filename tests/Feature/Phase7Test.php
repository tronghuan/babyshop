<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\ChatbotConversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Chatbot\ChatbotAssistant;
use App\Services\Chatbot\ClaudeAssistant;
use App\Services\Chatbot\KnowledgeService;
use App\Services\Chatbot\MockAssistant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase7Test extends TestCase
{
    use RefreshDatabase;

    private function product(string $name): Product
    {
        $cat = Category::firstOrCreate(['slug' => 'c'], ['name' => 'C']);
        return Product::create([
            'category_id' => $cat->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name) . uniqid(),
            'price' => 200000, 'gender' => 'unisex', 'is_active' => true,
        ]);
    }

    private function blogPost(string $title, string $body): BlogPost
    {
        $cat = BlogCategory::firstOrCreate(['slug' => 'kb'], ['name' => 'KB']);
        return BlogPost::create([
            'blog_category_id' => $cat->id, 'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title) . uniqid(),
            'excerpt' => $body, 'body' => "<p>{$body}</p>", 'is_published' => true, 'published_at' => now(),
        ]);
    }

    public function test_intent_detection(): void
    {
        $k = app(KnowledgeService::class);
        $this->assertEquals('order_lookup', $k->detectIntent('cho mình tra cứu đơn hàng BS260708ABCDEF'));
        $this->assertEquals('size', $k->detectIntent('bé nặng 8kg thì mặc size nào'));
        $this->assertEquals('product', $k->detectIntent('shop có bán bỉm không, giá bao nhiêu'));
        $this->assertEquals('greeting', $k->detectIntent('xin chào shop'));
        $this->assertEquals('blog', $k->detectIntent('làm sao để bé ngủ ngon'));
    }

    public function test_order_number_extraction(): void
    {
        $k = app(KnowledgeService::class);
        $this->assertEquals('BS260708ABCDEF', $k->extractOrderNumber('đơn bs260708abcdef của tôi'));
        $this->assertNull($k->extractOrderNumber('không có mã'));
    }

    public function test_blog_rag_retrieval(): void
    {
        $this->blogPost('Bí quyết giúp bé ngủ ngon', 'Giấc ngủ rất quan trọng với trẻ sơ sinh.');
        $this->blogPost('Chọn sữa công thức', 'Sữa công thức cho bé.');

        $results = app(KnowledgeService::class)->retrieveBlog('bé ngủ ngon');
        $this->assertGreaterThanOrEqual(1, $results->count());
        $this->assertStringContainsString('ngủ ngon', $results->first()->title);
    }

    public function test_mock_assistant_order_lookup(): void
    {
        $order = Order::create([
            'order_number' => 'BS260708TESTAA', 'customer_name' => 'U', 'customer_phone' => '0900000000',
            'province' => 'HN', 'district' => 'D', 'ward' => 'W', 'address_line' => 'A',
            'subtotal' => 200000, 'total' => 200000, 'status' => 'shipping',
        ]);

        $reply = app(MockAssistant::class)->reply('kiểm tra đơn BS260708TESTAA');
        $this->assertEquals('order_lookup', $reply->intent);
        $this->assertStringContainsString('Đang giao', $reply->text);
    }

    public function test_mock_assistant_product_and_blog(): void
    {
        $this->product('Bỉm Merries size M');
        $reply = app(MockAssistant::class)->reply('shop có bỉm không');
        $this->assertEquals('product', $reply->intent);
        $this->assertNotEmpty($reply->sources);

        $this->blogPost('Mẹo ăn dặm cho bé', 'Ăn dặm đúng cách.');
        $blog = app(MockAssistant::class)->reply('bé mấy tháng thì ăn dặm');
        $this->assertEquals('blog', $blog->intent);
    }

    public function test_chat_endpoint_persists_conversation(): void
    {
        $this->blogPost('Hướng dẫn ăn dặm', 'Nội dung ăn dặm');

        $res = $this->postJson('/chatbot/hoi', ['message' => 'bé ăn dặm thế nào']);
        $res->assertOk()->assertJsonStructure(['text', 'intent', 'sources', 'tags']);

        $this->assertDatabaseCount('chatbot_conversations', 1);
        $conv = ChatbotConversation::first();
        $this->assertEquals(2, $conv->messages()->count());   // user + assistant
        $this->assertContains('topic:blog', $conv->fresh()->tags ?? []);
    }

    public function test_claude_assistant_used_when_key_set(): void
    {
        config()->set('services.anthropic.api_key', 'sk-test');
        config()->set('services.anthropic.model', 'claude-opus-4-8');

        Http::fake([
            '*/v1/messages' => Http::response([
                'content' => [['type' => 'text', 'text' => 'Chào bạn, mình là Claude của Babyshop.']],
                'stop_reason' => 'end_turn',
            ], 200),
        ]);

        $assistant = app(ChatbotAssistant::class);
        $this->assertInstanceOf(ClaudeAssistant::class, $assistant);

        $reply = $assistant->reply('xin chào');
        $this->assertStringContainsString('Claude của Babyshop', $reply->text);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/v1/messages')
            && $request['model'] === 'claude-opus-4-8'
            && $request->hasHeader('x-api-key', 'sk-test'));
    }

    public function test_claude_assistant_falls_back_on_error(): void
    {
        config()->set('services.anthropic.api_key', 'sk-test');
        Http::fake(['*/v1/messages' => Http::response('server error', 500)]);
        $this->product('Sữa Meiji');

        $reply = app(ChatbotAssistant::class)->reply('shop có sữa không');
        // Fallback mock vẫn trả lời được (không rỗng)
        $this->assertNotEmpty($reply->text);
        $this->assertEquals('product', $reply->intent);
    }

    public function test_admin_chatbot_pages_render(): void
    {
        $admin = User::create(['name' => 'A', 'email' => 'a@a.vn', 'password' => bcrypt('x'), 'is_admin' => true]);
        $conv = ChatbotConversation::create(['session_id' => 'sess1', 'tags' => ['intent:product']]);
        $conv->messages()->create(['role' => 'user', 'content' => 'hi']);
        $conv->messages()->create(['role' => 'assistant', 'content' => 'hello', 'intent' => 'greeting']);

        $this->actingAs($admin)->get('/admin/chatbot-conversations')->assertOk();
        $this->actingAs($admin)->get('/admin/chatbot-conversations/' . $conv->id)->assertOk();
    }
}
