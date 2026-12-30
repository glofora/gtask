<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    protected function casts(): array
    {
        return ['ad_settings' => 'array'];
    }

    protected $fillable = [
        'code',
        'name',
        'description',
        'theme_accent',
        'position',
    ];

    public const THEME_ACCENTS = [
        'emerald' => 'Emerald Green',
        'indigo' => 'Indigo Royal',
        'violet' => 'Violet Pulse',
        'sky' => 'Sky Blue',
        'amber' => 'Amber Gold',
        'rose' => 'Rose Crimson',
    ];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_user')->withTimestamps();
    }

    public function lists(): HasMany
    {
        return $this->hasMany(BoardList::class)->orderBy('position')->orderBy('id');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class)->orderBy('position')->orderBy('id');
    }
}
