<?php

namespace App\Support;

use App\Models\Entry;
use App\Models\EntryState;

final class ModuleContent
{
    private const RELATIONS = [
        'website' => ['homepageSection', 'statisticalContent', 'service', 'serviceDocument'],
        'assistant' => ['assistantChoices.targetEntry:id,slug', 'statisticalIndicator.observations'],
        'settings' => [
            'agencyProfile.socialMedia',
            'agencyProfile.footerMenu.links.targetEntry:id,slug',
            'agencyProfile.footerMenu.exclusions.documentEntry:id,slug',
        ],
    ];

    public static function relations(?string $module, bool $publishedOnly): array
    {
        $relations = [];
        $root = $publishedOnly ? 'publishedState' : 'states';
        foreach (self::RELATIONS as $key => $paths) {
            if (($module !== null && $module !== $key) || ! config("app.module_reads.$key")) {
                continue;
            }
            foreach ($paths as $path) {
                $relations[] = "$root.$path";
            }
        }

        return $relations;
    }

    public static function read(Entry $entry, string $slot): ?array
    {
        $source = $entry->{$slot};
        $module = match ($entry->kind) {
            'assistant', 'settings' => $entry->kind,
            default => 'website',
        };
        // Publication is still authorized by the parent. A stale child cannot expose a withdrawn slot.
        if ($source === null || ! $entry->exists || $entry->archived_at !== null || ! config("app.module_reads.$module")) {
            return $source;
        }

        $state = self::state($entry, $slot);
        if (! $state) {
            return $source;
        }

        return match ($module) {
            'website' => WebsiteStates::payload($entry, $slot, $state),
            'assistant' => AssistantStates::payload($state, $source),
            'settings' => SettingsStates::payload($state, $source),
        };
    }

    private static function state(Entry $entry, string $slot): ?EntryState
    {
        return $entry->relationLoaded('states')
            ? $entry->states->firstWhere('slot', $slot)
            : $entry->{$slot.'State'};
    }

    public static function series(Entry $entry, string $slot): array
    {
        if (config('app.module_reads.assistant') && $entry->archived_at === null && $entry->{$slot} !== null) {
            $indicator = self::state($entry, $slot)?->statisticalIndicator;
            if ($indicator) {
                return $indicator->series();
            }
        }

        return PstContent::series($entry->{$slot} + ['body' => '']);
    }
}
