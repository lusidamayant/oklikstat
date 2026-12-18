<?php

namespace App\Support;

use App\Models\Entry;
use App\Models\EntryState;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class WebsiteStates
{
    // Legacy payload keys map to English column names. Unmapped fields stay in the source.
    private const COMMON = [
        'title' => 'title', 'body' => 'body', 'aliases' => 'aliases', 'position' => 'sort_order',
        'date' => 'publication_date', 'meta' => 'meta_title', 'description' => 'meta_description',
        'image' => 'image_path', 'alt' => 'image_alt_text',
    ];

    private const DESTINATION = ['url' => 'url', 'file' => 'file_path'];

    private const FIELDS = [
        'homepageSection' => [
            'search_title' => 'search_title', 'search_placeholder' => 'search_placeholder',
            'section_label' => 'section_label', 'share_image' => 'share_image_path',
        ],
        'statisticalContent' => self::DESTINATION + ['on_homepage' => 'show_on_homepage', 'in_search' => 'include_in_search'],
        'service' => self::DESTINATION,
        'serviceDocument' => self::DESTINATION,
    ];

    private const SECTIONS = ['beranda' => 'hero', 'layanan' => 'services'];

    private static function relation(Entry $entry): ?string
    {
        return match (true) {
            $entry->kind === 'page' && isset(self::SECTIONS[$entry->slug]) => 'homepageSection',
            in_array($entry->kind, Entry::STATISTICS, true) => 'statisticalContent',
            $entry->kind === 'layanan' => 'service',
            $entry->kind === 'pst' => 'serviceDocument',
            default => null,
        };
    }

    private static function columns(array $payload, array $mapping): array
    {
        $columns = [];
        foreach ($mapping as $key => $column) {
            $columns[$column] = $payload[$key] ?? null;
        }

        return $columns;
    }

    // The existing editor and seeder save entries inside their publication transaction.
    public static function sync(Entry $entry): void
    {
        $relation = self::relation($entry);
        if (! $relation || $entry->archived_at !== null) {
            return;
        }

        foreach (['draft', 'published'] as $slot) {
            $payload = $entry->{$slot};
            if ($payload === null) {
                $entry->states()->where('slot', $slot)->delete();

                continue;
            }

            $state = $entry->states()->updateOrCreate(['slot' => $slot], self::columns($payload, self::COMMON));
            $fields = self::columns($payload, self::FIELDS[$relation]);
            if ($relation === 'homepageSection') {
                $fields['section'] = self::SECTIONS[$entry->slug];
            }
            $state->{$relation}()->updateOrCreate([], $fields);
        }

        $entry->unsetRelation('states')->unsetRelation('draftState')->unsetRelation('publishedState');
    }

    public static function backfill(): void
    {
        Entry::withTrashed()->whereNull('archived_at')->whereIn('kind', ['page', ...array_keys(Entry::TYPES)])
            ->select('id')->chunkById(100, function ($batch): void {
                DB::transaction(function () use ($batch): void {
                    $entries = Entry::withTrashed()->whereKey($batch->modelKeys())->orderBy('id')->lockForUpdate()->get();
                    foreach ($entries as $entry) {
                        self::sync($entry);
                    }
                });
            });
    }

    // Reconstruct the legacy shape without introducing missing keys or changing scalar types.
    public static function payload(Entry $entry, string $slot, ?EntryState $state = null): ?array
    {
        if (! in_array($slot, ['draft', 'published'], true)) {
            throw new \InvalidArgumentException('Invalid entry state slot.');
        }
        $relation = self::relation($entry);
        $payload = $entry->{$slot};
        if (! $relation || $entry->archived_at !== null) {
            return $payload;
        }

        $state ??= $entry->states->firstWhere('slot', $slot);
        if ($state === null && $payload === null) {
            return null;
        }
        if (! $state || $payload === null || ! $state->{$relation}) {
            throw new RuntimeException("Missing or unexpected {$slot} state for entry {$entry->id}.");
        }
        $detail = $state->{$relation};
        if ($relation === 'homepageSection' && $detail->section !== self::SECTIONS[$entry->slug]) {
            throw new RuntimeException("Incorrect homepage section for entry {$entry->id}.");
        }

        $values = $state->attributesToArray() + $detail->attributesToArray();
        foreach (self::COMMON + self::FIELDS[$relation] as $key => $column) {
            $value = $values[$column];
            if ($value === null && ! array_key_exists($key, $payload)) {
                continue;
            }
            if (is_bool($value) && in_array($payload[$key] ?? null, ['0', '1', 0, 1], true)) {
                $value = (int) $value;
            }
            if ($value !== null && is_string($payload[$key] ?? null) && is_int($value)) {
                $value = (string) $value;
            }
            $payload[$key] = $value;
        }

        return $payload;
    }

    public static function verify(): array
    {
        $counts = ['draft' => 0, 'published' => 0];
        $relations = array_map(fn ($name) => 'states.'.$name, array_keys(self::FIELDS));
        $entries = Entry::withTrashed()->whereNull('archived_at')->whereIn('kind', ['page', ...array_keys(Entry::TYPES)])
            ->with($relations)->lazyById(100);

        foreach ($entries as $entry) {
            $relation = self::relation($entry);
            if (! $relation && $entry->states->isNotEmpty()) {
                throw new RuntimeException("Unexpected Website state for entry {$entry->id}.");
            }
            if (! $relation) {
                continue;
            }
            foreach ($entry->states as $state) {
                $children = array_filter(array_keys(self::FIELDS), fn ($name) => $state->{$name} !== null);
                if (array_values($children) !== [$relation]) {
                    throw new RuntimeException("Invalid Website relationships for state {$state->id}.");
                }
            }
            foreach (array_keys($counts) as $slot) {
                $payload = self::payload($entry, $slot);
                if ($payload !== $entry->{$slot}) {
                    throw new RuntimeException("Payload mismatch for entry {$entry->id} ({$slot}).");
                }
                $counts[$slot] += (int) ($payload !== null);
            }
        }

        return $counts;
    }
}
