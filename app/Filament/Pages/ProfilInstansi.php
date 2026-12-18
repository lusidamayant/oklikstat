<?php

namespace App\Filament\Pages;

use App\Filament\SettingsPage;
use App\Models\Entry;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ProfilInstansi extends SettingsPage
{
    protected string $view = 'filament.pages.profil-instansi';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    public ?TemporaryUploadedFile $brand = null;

    public bool $removeBrand = false;

    protected function editorFields(Entry $entry): array
    {
        $this->reset('brand', 'removeBrand');

        return Arr::only($entry->draftContent, ['title', 'body', 'email', 'phone']);
    }

    protected function changes(Entry $entry): array
    {
        $data = $this->validate([
            'fields.title' => 'required|string|max:150',
            'fields.body' => 'required|string|max:1000',
            'fields.email' => 'required|email|max:254',
            'fields.phone' => ['required', 'string', 'regex:/^62[0-9]{7,13}$/D'],
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'brand' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
        ])['fields'];
        foreach (['image' => 'removeImage', 'brand' => 'removeBrand'] as $field => $remove) {
            if ($this->$field) {
                $data[$field] = $this->$field->store('content', 'local');
                throw_unless($data[$field], new \RuntimeException('Unggahan gagal.'));
            } elseif ($this->$remove) {
                $data[$field] = null;
            }
        }

        return $data;
    }
}
