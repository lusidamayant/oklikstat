<?php

use App\Models\User;
use App\Support\PortalAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $permissions = collect(array_keys(PortalAccess::PERMISSIONS))
                ->mapWithKeys(fn (string $key) => [$key => Permission::findOrCreate($key, 'web')]);
            foreach (array_keys(PortalAccess::BUILT_INS) as $name) {
                $role = Role::findOrCreate($name, 'web');
                $role->givePermissionTo(match ($name) {
                    'admin' => $permissions->values()->all(),
                    'editor' => $permissions->only(['website.home', 'website.statistics', 'website.services', 'website.documents', 'assistant.edit'])->values()->all(),
                    default => [],
                });

                DB::table('users')->where('role', $name)->orderBy('id')->eachById(function ($user) use ($role): void {
                    DB::table('model_has_roles')->updateOrInsert([
                        'role_id' => $role->id, 'model_type' => User::class, 'model_id' => $user->id,
                    ]);
                });
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Role assignments belong to the permission tables. Never rewrite users on rollback.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
