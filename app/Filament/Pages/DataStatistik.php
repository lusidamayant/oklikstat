<?php

namespace App\Filament\Pages;

use App\Filament\AssistantTable;
use App\Models\Entry;
use App\Support\ModuleContent;
use App\Support\PstContent;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class DataStatistik extends AssistantTable
{
    protected static ?string $title = 'Data Statistik';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected ?string $subheading = 'Ubah nilai atau tambahkan tahun pada indikator. Setiap indikator memiliki satu draf bersama.';

    protected const MODE = 'values';

    protected function editorFields(Entry $entry): array
    {
        return ['values' => ModuleContent::series($entry, 'draft')['values']];
    }

    public function addYear(): void
    {
        $this->fields['values'][] = ['year' => '', 'value' => ''];
    }

    public function removeYear(int $index): void
    {
        if (count($this->fields['values']) > 1) {
            unset($this->fields['values'][$index]);
            $this->fields['values'] = array_values($this->fields['values']);
            $this->resetValidation();
        }
    }

    protected function draft(Entry $entry): array
    {
        $data = $this->validate(PstContent::valueRules())['fields'];

        return PstContent::indicator($data + ModuleContent::series($entry, 'draft')) + $entry->draftContent;
    }
}
