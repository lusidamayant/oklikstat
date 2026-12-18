<?php

namespace App\Filament\Pages;

use App\Filament\EntryEditor;
use App\Models\Entry;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

class Beranda extends EntryEditor
{
    protected static ?string $title = 'Beranda';

    protected ?string $subheading = 'Kelola bagian beranda dan informasi untuk mesin pencari.';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected string $view = 'filament.pages.beranda';

    public const TABS = ['hero' => 'Hero', 'statistics' => 'Konten Statistik', 'services' => 'Layanan', 'seo' => 'SEO'];

    #[Locked]
    public string $tab = 'hero';

    #[Locked]
    public ?int $archiveId = null;

    public ?TemporaryUploadedFile $shareImage = null;

    public bool $removeShareImage = false;

    protected function entries(): Builder
    {
        return Entry::where('kind', 'page')->whereNull('archived_at')->where('slug', $this->tab === 'services' ? 'layanan' : 'beranda');
    }

    public function mount(): void
    {
        if (request()->query('tab') === 'services') {
            $this->tab = 'services';
        }
        $this->open($this->entries()->firstOrFail()->id);
    }

    public function open(?int $id = null): void
    {
        parent::open($id);
        $this->reset('shareImage', 'removeShareImage');
    }

    public function selectTab(string $tab): void
    {
        abort_unless(isset(self::TABS[$tab]), 404);
        $switch = ($tab === 'services') !== ($this->tab === 'services');
        if ($switch) {
            $entry = $this->entries()->findOrFail($this->entryId);
            if ($this->fields != $this->editorFields($entry) || $this->image || $this->shareImage || $this->removeImage || $this->removeShareImage) {
                $this->addError('status', 'Simpan draf atau batalkan perubahan sebelum beralih antara Beranda dan Layanan.');

                return;
            }
        }
        $this->tab = $tab;
        if ($switch) {
            $this->open($this->entries()->firstOrFail()->id);
        }
    }

    protected function editorFields(Entry $entry): array
    {
        if ($entry->slug === 'layanan') {
            return ['title' => $entry->draftContent['title'], 'body' => $entry->draftContent['body'] ?? ''];
        }

        return $entry->draftContent + ['search_title' => 'Cari data statistik', 'search_placeholder' => 'Cari data statistik...', 'section_label' => 'Data statistik'];
    }

    public function save(): void
    {
        $entry = $this->entries()->findOrFail($this->entryId);
        Gate::authorize('edit', $entry);
        $rules = ['fields.title' => 'required|string|max:150', 'fields.body' => 'required|string|max:8000'];
        if ($entry->slug === 'beranda') {
            $rules += [
                'fields.search_title' => 'required|string|max:100',
                'fields.search_placeholder' => 'required|string|max:120',
                'fields.section_label' => 'required|string|max:100',
                'fields.aliases' => 'nullable|string|max:500',
                'fields.meta' => 'nullable|string|max:200',
                'fields.description' => 'nullable|string|max:500',
                'fields.alt' => 'nullable|string|max:200',
                'image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
                'shareImage' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            ];
        }
        $draft = array_replace($entry->draftContent, $this->validate($rules)['fields']);
        if ($entry->slug === 'beranda') {
            if (($this->image || (! $this->removeImage && isset($entry->draftContent['image']))) && blank($draft['alt'] ?? null)) {
                $this->addError('fields.alt', 'Isi deskripsi gambar latar.');

                return;
            }
            foreach (['image' => ['image', 'removeImage'], 'share_image' => ['shareImage', 'removeShareImage']] as $key => [$upload,$remove]) {
                if ($this->$upload) {
                    $draft[$key] = $this->$upload->store('content', 'local');
                    throw_unless($draft[$key], new \RuntimeException('Unggahan gagal.'));
                } elseif ($this->$remove) {
                    unset($draft[$key]);
                }
            }
        }
        $entry->change('draft', $this->version, $draft);
        $this->open($entry->id);
        session()->flash('notice', 'Draf tersimpan.');
    }

    public function showArchive(?int $id = null): void
    {
        $this->archiveId = $id === null ? null : Entry::whereNotNull('archived_at')->findOrFail($id)->id;
    }

    protected function getViewData(): array
    {
        $archive = Entry::whereNotNull('archived_at')->orderBy('kind')->get()->keyBy('id');
        $archived = $archive->get($this->archiveId);

        return parent::getViewData() + [
            'archive' => $archive, 'archived' => $archived, 'archiveHistory' => $archived ? $this->history($archived) : [],
        ];
    }
}
