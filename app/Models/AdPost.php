<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdPost extends Model
{
    public function client(): BelongsTo
    {
        return $this->belongsTo(AdClient::class, 'ad_client_id');
    }

    protected $fillable = ['title', 'published_at', 'links', 'poster', 'creative', 'user_id'];

    protected function casts(): array
    {
        return ['links' => 'array'];
    }
}
