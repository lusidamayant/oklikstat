<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use RuntimeException;

class Revision extends Model
{
    public const UPDATED_AT = null;

    public const RESTORABLE_ACTIONS = ['import', 'publish', 'restore'];

    protected $hidden = ['snapshot'];

    public function actionLabel(): string
    {
        return match ($this->action) {
            'import' => 'Impor',
            'draft' => 'Draf',
            'submit' => 'Diajukan',
            'publish' => 'Terbit',
            'return' => 'Dikembalikan',
            'restore' => 'Dipulihkan',
            'withdraw' => 'Ditarik',
            default => $this->action,
        };
    }

    public function actionColor(): string
    {
        return match ($this->action) {
            'publish', 'restore' => 'success',
            'submit' => 'warning',
            'withdraw', 'return' => 'danger',
            default => 'gray',
        };
    }

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'created_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Revisions cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Revisions cannot be deleted.'));
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function isRestorable(): bool
    {
        return in_array($this->action, self::RESTORABLE_ACTIONS, true);
    }

    public static function record(Entry $entry, string $action, ?int $userId): self
    {
        $revision = new self;
        $revision->entry()->associate($entry);
        $revision->user_id = $userId;
        $revision->action = $action;
        $revision->snapshot = $entry->draft;
        if (! $revision->save()) {
            throw new RuntimeException('Could not record the content revision.');
        }

        return $revision;
    }
}
