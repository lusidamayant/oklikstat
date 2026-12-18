<?php

namespace App\Filament\Widgets;

use App\Filament\IndicatorSummary;
use App\Models\Entry;
use App\Support\PstContent;
use Filament\Widgets\Widget;

class AssistantOverview extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.assistant-overview';

    protected function getViewData(): array
    {
        $typed = config('app.module_reads.assistant');
        $entries = Entry::query()->when($typed, fn ($query) => $query->with([
            'dataCategory', 'publishedState.assistantMenu',
            'publishedState.statisticalIndicator.category', 'publishedState.statisticalIndicator.observations',
        ]))->where('kind', 'assistant')->whereNull('archived_at')
            ->whereNotNull('published')->get(['id', 'kind', 'slug', 'published'])->toBase()->keyBy('slug');
        $menus = $typed ? $entries->whereNotNull('publishedState.assistantMenu')->count() : $entries->only(array_keys(PstContent::MENU))->count();
        $categories = $typed ? $entries->whereNotNull('dataCategory')->count() : $entries->only(array_keys(PstContent::CATEGORIES))->count();
        $distribution = array_fill_keys(PstContent::CATEGORIES, 0);
        $observations = $unreadable = 0;
        $years = [];

        foreach ($entries as $slug => $entry) {
            $category = $typed ? $entry->publishedState?->statisticalIndicator?->category?->name : null;
            $category ??= PstContent::CATEGORIES[PstContent::category($slug)] ?? null;
            if (! $category) {
                continue;
            }
            $distribution[$category]++;
            $indicator = IndicatorSummary::fromPublished($entry);
            if (! $indicator) {
                $unreadable++;

                continue;
            }
            $observations += $indicator->observations;
            $years[$indicator->latestYear][] = $indicator->name;
        }
        krsort($years);

        return compact('menus', 'categories', 'distribution', 'observations', 'years', 'unreadable');
    }
}
