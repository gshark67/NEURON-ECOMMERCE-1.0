<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'chat_session_id',
    'role',
    'content',
    'recommended_products',
    'model',
    'latency_ms',
])]
class AiChatMessage extends Model
{
    protected function casts(): array
    {
        return [
            'recommended_products' => 'array',
            'latency_ms' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AiChatSession::class, 'chat_session_id');
    }
}
