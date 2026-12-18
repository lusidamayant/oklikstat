<?php

namespace App\Filament\Pages;

use App\Filament\AssistantTable;
use App\Models\Entry;
use App\Support\ModuleContent;
use App\Support\PstContent;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;

class IndikatorStatistik extends AssistantTable
{
    protected static ?string $title = 'Indikator Statistik';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected ?string $subheading = 'Kelola nama, satuan, dan sumber indikator. Nilai tahunan tersedia di Data Statistik.';

    protected const MODE = 'indicator';

    protected const CREATE_KINDS = ['assistant'];

    protected function editorFields(Entry $entry): array
    {
        return ['category' => PstContent::category($entry->slug)] + ModuleContent::series($entry, 'draft');
    }

    protected function draft(Entry $entry): array
    {
        $rules = [
            'fields.name' => 'required|string|max:140|not_regex:/[\r\n]/',
            'fields.unit' => 'required|string|max:60|not_regex:/[\r\n]/',
            'fields.source' => 'required|string|max:2000',
            'fields.category' => ['required', Rule::in($entry->exists ? [PstContent::category($entry->slug)] : array_keys(PstContent::CATEGORIES))],
        ];
        $series = $entry->exists ? ModuleContent::series($entry, 'draft') : ['footer' => 'Ketik kembali untuk kembali ke daftar data.'];
        if (! $entry->exists) {
            $rules += PstContent::valueRules();
        }
        $data = $this->validate($rules)['fields'];
        unset($data['category']);

        return PstContent::indicator($data + $series) + ($entry->draftContent ?? []);
    }
}
