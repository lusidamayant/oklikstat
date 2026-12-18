<?php

namespace App\Filament;

use App\Models\Entry;
use App\Support\PortalAccess;
use App\Support\PublishingService;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;

abstract class EntryEditor extends Page
{
    use WithFileUploads;

    protected const CREATE_KINDS = [];

    protected const ENTRY_KIND = 'page';

    abstract protected function entries(): Builder;

    #[Locked]
    public bool $editing = false;

    #[Locked]
    public ?int $entryId = null;

    #[Locked]
    public int $version = 0;

    public string $kind = '';

    public array $fields = [];

    public $file;

    public $image;

    public bool $removeFile = false;

    public bool $removeImage = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && PortalAccess::canEdit($user, static::CREATE_KINDS[0] ?? static::ENTRY_KIND);
    }

    public static function canCreateEntry(): bool
    {
        return static::canAccess() && static::CREATE_KINDS
            && Gate::allows('edit', new Entry(['kind' => static::CREATE_KINDS[0]]));
    }

    public function mount(): void
    {
        if (request()->boolean('create')) {
            abort_unless(static::canCreateEntry(), 403);
            $this->open();
        } elseif (request()->has('edit')) {
            $id = request()->integer('edit');
            abort_if($id < 1, 404);
            $this->open($id);
        }
    }

    public function open(?int $id = null): void
    {
        $this->reset('entryId', 'version', 'fields', 'kind', 'file', 'image', 'removeFile', 'removeImage');
        $this->resetValidation();
        $this->editing = true;
        $this->kind = static::CREATE_KINDS[0] ?? '';
        abort_if(! $id && ! static::canCreateEntry(), 403);
        if ($id) {
            $entry = $this->entries()->whereNull('archived_at')->findOrFail($id);
            Gate::authorize('edit', $entry);
            $this->entryId = $id;
            $this->version = $entry->version;
            $this->kind = $entry->kind;
            $this->fields = $this->editorFields($entry);
        }
    }

    protected function editorFields(Entry $entry): array
    {
        return $entry->draftContent;
    }

    public function save(): void
    {
        $entry = $this->entryId ? $this->entries()->findOrFail($this->entryId) : new Entry;
        $kind = $entry->kind ?? $this->kind;
        abort_unless($entry->exists || in_array($kind, static::CREATE_KINDS, true), 403);
        $entry->kind = $kind;
        Gate::authorize('edit', $entry);
        $rules = [
            'fields.title' => 'required|string|max:150',
            'fields.body' => 'nullable|string|max:8000',
            'fields.url' => 'nullable|url:https|max:2048',
            'fields.aliases' => 'nullable|string|max:500',
            'fields.position' => 'nullable|integer|min:0|max:9999',
            'fields.date' => 'nullable|date_format:Y-m-d',
            'fields.alt' => 'nullable|string|max:200',
            'fields.meta' => 'nullable|string|max:200',
            'fields.description' => 'nullable|string|max:500',
            'file' => 'nullable|file|mimes:pdf|max:10240',
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
        ];
        if (in_array($kind, Entry::STATISTICS, true)) {
            $rules['fields.on_homepage'] = 'sometimes|boolean';
            $rules['fields.in_search'] = 'sometimes|boolean';
        }
        $data = $this->validate($rules)['fields'];
        if (($this->image || (! $this->removeImage && isset($entry->draftContent['image']))) && blank($data['alt'] ?? null)) {
            $this->addError('fields.alt', 'Isi deskripsi gambar.');

            return;
        }
        foreach (['image', 'file'] as $key) {
            if ($this->$key) {
                $data[$key] = $this->$key->store('content', 'local');
                throw_unless($data[$key], new \RuntimeException('Unggahan gagal.'));
            } elseif (! ($key === 'file' ? $this->removeFile : $this->removeImage) && isset($entry->draftContent[$key])) {
                $data[$key] = $entry->draftContent[$key];
            }
        }
        DB::transaction(function () use ($entry, $data): void {
            if (! $entry->exists) {
                $entry->slug = Str::slug($data['title']).'-'.Str::lower(Str::random(6));
                $entry->draft = $data;
                $entry->save();
            }
            $entry->change('draft', $this->version, $data);
        });
        $this->open($entry->id);
        session()->flash('notice', 'Draf tersimpan.');
    }

    public function changeStatus(string $action, ?int $revision = null): void
    {
        abort_unless(in_array($action, PublishingService::STATUS_ACTIONS, true), 404);
        $entry = $this->entries()->findOrFail($this->entryId);
        $entry->change($action, $this->version, revision: $revision);
        $this->open($entry->id);
        session()->flash('notice', 'Status konten diperbarui.');
    }

    protected function canReorder(): bool
    {
        return false;
    }

    protected function orderedEntries(): Builder
    {
        return $this->entries();
    }

    public function reorder(int $id, int $position): void
    {
        abort_unless($this->canReorder(), 403);
        DB::transaction(function () use ($id, $position): void {
            $entries = $this->orderedEntries()->orderBy('id')->lockForUpdate()->get()
                ->sortBy(fn (Entry $item): int => (int) ($item->draftContent['position'] ?? 100))->values();
            $from = $entries->search(fn (Entry $item): bool => $item->id === $id);
            abort_if($from === false || $position < 0 || $position >= $entries->count(), 422);
            $moved = $entries->pull($from);
            $entries = $entries->values();
            $entries->splice($position, 0, [$moved]);
            foreach ($entries as $index => $item) {
                if (($item->draftContent['position'] ?? null) !== $index + 1) {
                    $item->change('draft', $item->version, ['position' => $index + 1] + $item->draftContent);
                }
            }
        });
        session()->flash('notice', 'Urutan disimpan sebagai draf. Tinjau dan terbitkan perubahan pada setiap entri.');
    }

    protected function history(Entry $entry): Collection
    {
        return $entry->revisions()->with('user:id,name')->latest('id')
            ->get(['id', 'entry_id', 'user_id', 'action', 'created_at']);
    }

    protected function getViewData(): array
    {
        $selected = $this->entryId ? $this->entries()->findOrFail($this->entryId) : null;

        return [
            'admin' => $selected && Gate::allows('publish', $selected),
            'selected' => $selected,
            'createKinds' => array_intersect_key(Entry::KINDS, array_flip(static::CREATE_KINDS)),
            'history' => $selected ? $this->history($selected) : [],
        ];
    }
}
