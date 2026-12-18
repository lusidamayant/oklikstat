<?php

namespace App\Filament\Pages;

use App\Filament\AssistantTable;
use App\Models\Entry;
use App\Support\PstContent;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MenuAsisten extends AssistantTable
{
    protected static ?string $title = 'Menu Asisten';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected ?string $subheading = 'Kelola sambutan dan jawaban untuk pilihan A sampai E.';

    protected const MODE = 'menu';

    protected function editorFields(Entry $entry): array
    {
        return ['body' => $entry->draftContent['body']];
    }

    protected function draft(Entry $entry): array
    {
        $data = $this->validate(['fields.body' => 'required|string|max:8000', 'fields.choices' => 'prohibited'])['fields'];
        $body = str_replace("\r\n", "\n", $data['body']);
        if ($entry->slug === 'data') {
            preg_match_all('/^\d+\. .+$/m', $body, $matches);
            $expected = [];
            foreach (array_values(PstContent::CATEGORIES) as $index => $name) {
                $expected[] = ($index + 1).'. '.$name;
            }
            if ($matches[0] !== $expected) {
                throw ValidationException::withMessages(['fields.body' => 'Pertahankan kelima kategori beserta urutan aslinya.']);
            }
        }

        return ['body' => $body, 'title' => Str::before($body, "\n")] + $entry->draftContent;
    }
}
