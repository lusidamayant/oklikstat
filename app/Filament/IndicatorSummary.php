<?php

namespace App\Filament;

use App\Models\Entry;
use App\Support\ModuleContent;
use Illuminate\Validation\ValidationException;

final readonly class IndicatorSummary
{
    private function __construct(public string $name, public int $latestYear, public int $observations) {}

    public static function fromPublished(Entry $entry): ?self
    {
        if (! $entry->published) {
            return null;
        }
        try {
            $series = ModuleContent::series($entry, 'published');
        } catch (ValidationException) {
            return null;
        }

        $values = $series['values'] ?? [];
        $dates = array_column($values, 'year');
        if (! $dates || count($dates) !== count($values)) {
            return null;
        }

        return new self($series['name'] ?? $entry->slug, (int) max($dates), count($values));
    }
}
