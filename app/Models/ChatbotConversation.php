<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatbotConversation extends Model
{
    protected $fillable = ['user_id', 'session_id', 'tags'];

    protected $casts = ['tags' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatbotMessage::class, 'conversation_id');
    }

    /** Gộp thêm tag hành vi (không trùng lặp). */
    public function addTags(array $newTags): void
    {
        $tags = array_values(array_unique(array_merge($this->tags ?? [], $newTags)));
        $this->update(['tags' => $tags]);
    }
}
