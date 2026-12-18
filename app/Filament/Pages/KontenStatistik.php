<?php

namespace App\Filament\Pages;

use App\Filament\WebsiteTable;
use App\Models\Entry;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class KontenStatistik extends WebsiteTable
{
    protected static ?string $title = 'Konten Statistik';

    protected ?string $subheading = 'Atur tampilan publikasi, berita resmi, dan topik statistik di beranda dan pencarian.';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected const CREATE_KINDS = Entry::STATISTICS;

    public function open(?int $id = null): void
    {
        parent::open($id);
        $this->fields['on_homepage'] ??= true;
        $this->fields['in_search'] ??= true;
    }

    protected function editorFields(Entry $entry): array
    {
        return $entry->draftContent + ['on_homepage' => $entry->default_on_homepage];
    }
}
