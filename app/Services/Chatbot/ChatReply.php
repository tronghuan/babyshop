<?php

namespace App\Services\Chatbot;

class ChatReply
{
    /**
     * @param array<int, array{type:string,label:string,url?:string}> $sources
     */
    public function __construct(
        public string $text,
        public string $intent = 'other',
        public array $sources = [],
        public array $tags = [],
    ) {
    }

    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'intent' => $this->intent,
            'sources' => $this->sources,
            'tags' => $this->tags,
        ];
    }
}
