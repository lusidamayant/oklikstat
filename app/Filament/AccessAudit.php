<?php

namespace App\Filament;

use App\Models\AuditLog;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use LogicException;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class AccessAudit
{
    // Filament saves relationship fields between these hooks, inside the same transaction.
    public static function track(Action $action): Action
    {
        return $action->databaseTransaction()->before(function (Action $action): void {
            Gate::authorize('access.manage');
            $record = $action instanceof CreateAction ? null : $action->getRecord();
            $before = $record ? self::state($record->newQueryWithoutScopes()->lockForUpdate()->findOrFail($record->getKey())) : [];
            $actor = auth()->user()->only(['id', 'name']);

            $action->after(function (Model $record) use ($before, $actor): void {
                $after = $record->exists ? self::state($record->fresh()) : [];
                if ($before === $after) {
                    return;
                }

                $log = new AuditLog;
                $log->actor_id = $actor['id'];
                $log->actor_name = $actor['name'];
                $log->subject_type = match (true) {
                    $record instanceof User => 'account',
                    $record instanceof Role => 'role',
                    $record instanceof Permission => 'permission',
                };
                $log->subject_id = $record->getKey();
                $log->subject_name = $after['name'] ?? $before['name'];
                $log->action = match (true) {
                    ! $before => 'create',
                    ! $after || ($after['deleted'] ?? false) => 'delete',
                    $before['deleted'] ?? false => 'restore',
                    $record instanceof Permission => 'assign',
                    default => 'update',
                };
                $log->changes = self::changes($before, $after);
                if (! $log->save()) {
                    throw new RuntimeException('Could not record the audit log.');
                }
            });
        });
    }

    private static function state(Model $record): array
    {
        return match (true) {
            $record instanceof User => $record->only(['name', 'role', 'email']) + ['deleted' => $record->trashed()],
            $record instanceof Role => [
                'name' => $record->name,
                'permissions' => $record->permissions()->pluck('permissions.name')->sort()->values()->all(),
            ],
            $record instanceof Permission => [
                'name' => $record->name,
                'roles' => $record->roles()->pluck('roles.name')->sort()->values()->all(),
            ],
            default => throw new LogicException('Unsupported audit subject.'),
        };
    }

    private static function changes(array $before, array $after): array
    {
        $changes = [];
        foreach (array_keys($before + $after) as $key) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;
            if ($old === $new) {
                continue;
            }
            if ($key === 'email') {
                if ($before && $after) {
                    $changes[$key] = ['changed' => true];
                }

                continue;
            }
            $changes[$key] = ['before' => $old, 'after' => $new];
        }

        return $changes;
    }
}
