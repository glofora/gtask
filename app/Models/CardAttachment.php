<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardAttachment extends Model
{
    protected $fillable = [
        'card_id',
        'user_id',
        'original_name',
        'storage_path',
        'mime_type',
        'size_bytes',
        'original_size_bytes',
        'is_image',
    ];

    protected function casts(): array
    {
        return [
            'is_image' => 'boolean',
            'size_bytes' => 'integer',
            'original_size_bytes' => 'integer',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
