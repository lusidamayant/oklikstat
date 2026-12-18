<?php

namespace App\Policies;

use App\Models\Entry;
use App\Models\User;
use App\Support\PortalAccess;

class EntryPolicy
{
    public function edit(User $user, Entry $entry): bool
    {
        return PortalAccess::canEdit($user, $entry->kind);
    }

    public function delete(User $user, Entry $entry): bool
    {
        return $this->edit($user, $entry) && $user->can('content.trash') && ! $entry->required && ! $entry->trashed()
            && ! Entry::where('kind', 'assistant')->where(function ($query) use ($entry): void {
                $query->whereJsonContains('draft->choices', $entry->slug)->orWhereJsonContains('published->choices', $entry->slug);
            })->exists();
    }

    public function restore(User $user, Entry $entry): bool
    {
        return $this->edit($user, $entry) && $user->can('content.trash') && $entry->trashed();
    }

    public function publish(User $user, Entry $entry): bool
    {
        return $this->edit($user, $entry) && $user->can('content.publish');
    }
}
