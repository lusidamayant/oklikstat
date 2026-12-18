<?php

namespace App\Filament\Pages;

use App\Filament\AssistantTable;
use App\Models\Entry;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class KategoriData extends AssistantTable
{
    protected static ?string $title = 'Kategori Data';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected ?string $subheading = 'Lima kategori asli. Nama dan urutan tetap, petunjuk dapat disunting.';

    protected const MODE = 'category';

    protected function editorFields(Entry $entry): array
    {
        $parts = explode("\n\n", $entry->draftContent['body']);

        return ['prompt' => Str::before($parts[1], "\n"), 'footer' => $parts[2]];
    }

    protected function draft(Entry $entry): array
    {
        $data = $this->validate(['fields.prompt' => 'required|string|max:200|not_regex:/[\r\n]/', 'fields.footer' => 'required|string|max:500|not_regex:/[\r\n]/'])['fields'];
        $list = Str::after(explode("\n\n", $entry->draftContent['body'])[1], "\n");
        $body = $entry->draftContent['title']."\n\n".$data['prompt']."\n".$list."\n\n".$data['footer'];

        return ['body' => $body] + $entry->draftContent;
    }
}
