<?php

namespace App\Policies;

use App\Models\User;
use App\Support\PortalAccess;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('access.manage');
    }

    public function view(User $user, Role $role): bool
    {
        return $this->viewAny($user) && $role->guard_name === 'web';
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Role $role): bool
    {
        return $this->view($user, $role) && ! isset(PortalAccess::BUILT_INS[$role->name]);
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->update($user, $role) && ! $role->users()->withTrashed()->exists();
    }
}
