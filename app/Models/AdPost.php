<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdPost extends Model
{
    protected $fillable = ['title', 'published_at', 'links', 'poster', 'creative', 'user_id'];

    protected function casts(): array
    {
        return ['links' => 'array'];
    }
}
