<?php

namespace App\Services\Chatbot;

interface ChatbotAssistant
{
    /**
     * @param array<int, array{role:string, content:string}> $history
     */
    public function reply(string $message, array $history = []): ChatReply;
}
