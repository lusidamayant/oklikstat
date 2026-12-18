<?php

namespace App\Filament;

use App\Models\Entry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

abstract class SettingsPage extends EntryEditor
{
    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.edit') ?? false;
    }

    protected function entries(): Builder
    {
        return Entry::where('kind', 'settings')->where('slug', 'kontak');
    }

    public function mount(): void
    {
        $this->open($this->entries()->firstOrFail()->id);
    }

    abstract protected function changes(Entry $entry): array;

    public function save(): void
    {
        $entry = $this->entries()->findOrFail($this->entryId);
        Gate::authorize('edit', $entry);
        $draft = array_replace($entry->draftContent, $this->changes($entry));
        $entry->change('draft', $this->version, $draft);
        $this->open($entry->id);
        session()->flash('notice', 'Draf pengaturan tersimpan.');
    }
}
