<?php

namespace App\Models;

use App\Support\PortalAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const SUBJECTS = ['account' => 'Akun', 'role' => 'Peran', 'permission' => 'Hak Akses'];

    public const ACTIONS = [
        'create' => 'Dibuat', 'update' => 'Diubah', 'delete' => 'Dihapus',
        'restore' => 'Dipulihkan', 'assign' => 'Peran diatur',
    ];

    protected $hidden = ['changes'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit logs cannot be edited.'));
        static::deleting(fn () => throw new LogicException('Audit logs cannot be deleted.'));
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    public function title(): string
    {
        return $this->subject_type === 'permission'
            ? (PortalAccess::PERMISSIONS[$this->subject_name] ?? $this->subject_name)
            : $this->subject_name;
    }

    public function actionColor(): string
    {
        return match ($this->action) {
            'create', 'restore' => 'success',
            'delete' => 'danger',
            default => 'info',
        };
    }
}
