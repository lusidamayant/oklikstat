<?php

namespace App\Support;

use App\Models\Assistant\DataCategory;
use App\Models\Entry;
use App\Models\EntryState;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class AssistantStates
{
    public static function backfill(): void
    {
        DB::transaction(function (): void {
            $entries = Entry::withTrashed()->whereKind('assistant')->whereNull('archived_at')
                ->orderBy('id')->lockForUpdate()->get();
            if ($entries->isEmpty()) {
                return;
            }

            $ids = Entry::withTrashed()->pluck('id', 'slug')->all();
            foreach (PstContent::CATEGORIES as $slug => $name) {
                $category = $entries->firstWhere('slug', $slug);
                if (! $category) {
                    throw new RuntimeException("Missing official assistant category: {$slug}.");
                }
                $category->dataCategory()->updateOrCreate([], ['name' => $name]);
            }

            foreach ($entries as $entry) {
                self::sync($entry, $ids);
            }
            self::verify();
        });
    }

    // The caller holds the entry lock and transaction. Derived menu choices remain catalog-only.
    public static function sync(Entry $entry, ?array $ids = null): void
    {
        if ($entry->kind !== 'assistant' || $entry->archived_at !== null) {
            return;
        }
        $category = PstContent::category($entry->slug);
        $targets = [$category, ...($entry->draft['choices'] ?? []), ...($entry->published['choices'] ?? [])];
        $ids ??= Entry::withTrashed()->whereIn('slug', $targets)->pluck('id', 'slug')->all();

        foreach (['draft', 'published'] as $slot) {
            $payload = $entry->{$slot};
            if ($payload === null) {
                $entry->states()->where('slot', $slot)->delete();

                continue;
            }

            $state = $entry->states()->updateOrCreate(['slot' => $slot], [
                'title' => $payload['title'] ?? null,
                'body' => $payload['body'] ?? null,
            ]);
            if (isset(PstContent::MENU[$entry->slug])) {
                $state->assistantMenu()->updateOrCreate([], ['menu_key' => $entry->slug]);
            } elseif (! isset(PstContent::CATEGORIES[$entry->slug])) {
                if (! isset(PstContent::CATEGORIES[$category], $ids[$category])) {
                    throw new RuntimeException("Unknown category for assistant entry {$entry->id}.");
                }
                self::syncIndicator($state, $ids[$category], self::series($entry, $slot));
            }

            $choices = $payload['choices'] ?? [];
            $state->assistantChoices()->where('position', '>', count($choices))->delete();
            foreach ($choices as $index => $slug) {
                if (! isset($ids[$slug])) {
                    throw ValidationException::withMessages(['status' => "Pilihan asisten tidak ditemukan: {$slug}"]);
                }

                $state->assistantChoices()->updateOrCreate(['position' => $index + 1], ['target_entry_id' => $ids[$slug]]);
            }
        }

        $entry->unsetRelation('states')->unsetRelation('draftState')->unsetRelation('publishedState');
    }

    private static function series(Entry $entry, string $slot): array
    {
        $payload = $entry->{$slot};
        try {
            $series = PstContent::series($payload + ['title' => '', 'body' => '']);
        } catch (ValidationException $exception) {
            throw new RuntimeException("Unreadable {$slot} series for {$entry->slug}.", previous: $exception);
        }
        $values = $series['values'] ?? [];
        if (! $values || count(array_unique(array_column($values, 'year'))) !== count($values)) {
            throw new RuntimeException("Missing or duplicate {$slot} years for {$entry->slug}.");
        }
        foreach ($values as $index => $row) {
            $values[$index] = ['year' => (string) $row['year'], 'value' => $row['value']];
        }

        return [
            'name' => $series['name'], 'unit' => $series['unit'], 'source' => $series['source'],
            'footer' => $series['footer'], 'values' => $values,
        ];
    }

    private static function syncIndicator(EntryState $state, int $categoryId, array $series): void
    {
        $values = Arr::pull($series, 'values');
        $indicator = $state->statisticalIndicator()->updateOrCreate([], ['category_entry_id' => $categoryId] + $series);
        $indicator->observations()->whereNotIn('year', array_column($values, 'year'))->delete();
        foreach ($values as $index => $row) {
            $indicator->observations()->updateOrCreate(['year' => $row['year']], [
                'position' => $index + 1,
                'value_text' => $row['value'],
            ]);
        }
    }

    public static function payload(EntryState $state, array $source): array
    {
        $indicator = $state->statisticalIndicator;
        if ($indicator) {
            $series = $indicator->series();
            $reply = PstContent::indicator($series);
            $source['title'] = $reply['title'];
            $source['body'] = $reply['body'];
            // Imported replies omit series. Its presence controls dynamic category numbering.
            if (isset($source['series'])) {
                foreach ($series['values'] as $index => $row) {
                    if (is_int($source['series']['values'][$index]['year'] ?? null)) {
                        $series['values'][$index]['year'] = (int) $row['year'];
                    }
                }
                $source['series'] = array_replace($source['series'], $series);
            }
        } else {
            foreach (['title', 'body'] as $key) {
                if ($state->{$key} !== null || array_key_exists($key, $source)) {
                    $source[$key] = $state->{$key};
                }
            }
        }
        if (isset($source['choices']) || $state->assistantChoices->isNotEmpty()) {
            $source['choices'] = $state->assistantChoices->pluck('targetEntry.slug')->all();
        }

        return $source;
    }

    public static function verify(): array
    {
        $empty = ['menus' => 0, 'categories' => 0, 'indicators' => 0, 'choices' => 0, 'observations' => 0];
        $counts = ['categories' => DataCategory::count(), 'draft' => $empty, 'published' => $empty];
        $entries = Entry::withTrashed()->whereKind('assistant')->whereNull('archived_at')->with([
            'dataCategory', 'states.assistantMenu', 'states.assistantChoices.targetEntry',
            'states.statisticalIndicator.category.entry', 'states.statisticalIndicator.observations',
        ])->lazyById(100);

        foreach ($entries as $entry) {
            foreach (['draft', 'published'] as $slot) {
                $state = $entry->states->firstWhere('slot', $slot);
                $payload = $entry->{$slot};
                if ($state === null && $payload === null) {
                    continue;
                }
                $error = "Assistant mismatch for {$entry->slug} ({$slot}).";
                if (! $state || $payload === null || $state->title !== ($payload['title'] ?? null) || $state->body !== ($payload['body'] ?? null)) {
                    throw new RuntimeException($error);
                }
                $choices = $state->assistantChoices;
                if ($choices->pluck('targetEntry.slug')->all() !== ($payload['choices'] ?? [])
                    || $choices->contains(fn ($choice, $index) => $choice->position !== $index + 1)) {
                    throw new RuntimeException($error);
                }
                $counts[$slot]['choices'] += $choices->count();
                $indicator = $state->statisticalIndicator;
                if (isset(PstContent::MENU[$entry->slug])) {
                    if ($state->assistantMenu?->menu_key !== $entry->slug || $indicator || $entry->dataCategory) {
                        throw new RuntimeException($error);
                    }
                    $counts[$slot]['menus']++;
                } elseif (isset(PstContent::CATEGORIES[$entry->slug])) {
                    if ($entry->dataCategory?->name !== PstContent::CATEGORIES[$entry->slug] || $indicator || $state->assistantMenu) {
                        throw new RuntimeException($error);
                    }
                    $counts[$slot]['categories']++;
                } else {
                    if (! $indicator || $state->assistantMenu || $entry->dataCategory
                        || $indicator->category->entry->slug !== PstContent::category($entry->slug)
                        || $indicator->observations->contains(fn ($row, $index) => $row->position !== $index + 1)
                        || $indicator->series() !== self::series($entry, $slot)) {
                        throw new RuntimeException($error);
                    }
                    $counts[$slot]['indicators']++;
                    $counts[$slot]['observations'] += $indicator->observations->count();
                }
            }
        }

        return $counts;
    }
}
