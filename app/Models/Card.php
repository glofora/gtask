<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Card extends Model
{
    protected $fillable = [
        'workspace_id',
        'board_list_id',
        'title',
        'description',
        'priority',
        'due_date',
        'labels',
        'position',
    ];

    public const PRIORITIES = ['high', 'medium', 'low'];

    protected static function booted(): void
    {
        static::deleting(function (Card $card): void {
            $card->attachments->each(function (CardAttachment $attachment): void {
                if ($attachment->storage_path && Storage::disk('local')->exists($attachment->storage_path)) {
                    Storage::disk('local')->delete($attachment->storage_path);
                }
            });
        });
    }

    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
            'labels' => 'array',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function boardList(): BelongsTo
    {
        return $this->belongsTo(BoardList::class);
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'card_user')->withTimestamps();
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('position')->orderBy('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CardComment::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CardAttachment::class)->orderByDesc('created_at')->orderByDesc('id');
    }
}
