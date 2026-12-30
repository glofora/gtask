<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class AdClient extends Model
{
    protected $fillable = ['workspace_id', 'name', 'contact', 'plan', 'starts', 'ends', 'targets', 'creatives', 'active'];

    protected function casts(): array
    {
        return ['targets' => 'array', 'creatives' => 'array', 'active' => 'boolean'];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(AdPost::class);
    }

    public function credits(Collection $posts, string $channel): int
    {
        return $channel === 'Combined' ? $posts->count() : $posts->filter(fn ($post) => array_key_exists($channel, $post->links))->count();
    }
}
