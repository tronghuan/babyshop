<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\ChatbotConversation;
use App\Services\Chatbot\ChatbotAssistant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatbotController extends Controller
{
    public function __construct(private ChatbotAssistant $assistant)
    {
    }

    public function chat(Request $request)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $conversation = ChatbotConversation::firstOrCreate(
            ['session_id' => session()->getId()],
            ['user_id' => Auth::id()],
        );
        if (Auth::check() && ! $conversation->user_id) {
            $conversation->update(['user_id' => Auth::id()]);
        }

        // Lưu tin nhắn khách
        $conversation->messages()->create(['role' => 'user', 'content' => $data['message']]);

        // Lịch sử gần đây để giữ ngữ cảnh
        $history = $conversation->messages()->latest()->take(10)->get()
            ->reverse()->values()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->slice(0, -1)->values()->all();   // bỏ tin cuối (là tin vừa gửi)

        $reply = $this->assistant->reply($data['message'], $history);

        // Lưu phản hồi + tag hành vi
        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $reply->text,
            'intent' => $reply->intent,
            'meta' => ['sources' => $reply->sources],
        ]);
        if (! empty($reply->tags)) {
            $conversation->addTags($reply->tags);
        }

        return response()->json($reply->toArray());
    }
}
