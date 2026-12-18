<?php

namespace App\Support;

use App\Models\Entry;
use App\Models\EntryState;
use App\Models\Settings\AgencyProfile;
use App\Models\Settings\FooterMenu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class SettingsStates
{
    private const GROUPS = ['services' => 'services', 'pst' => 'documents'];

    private static function contact(): Builder
    {
        return Entry::withTrashed()->where('kind', 'settings')->where('slug', 'kontak')->whereNull('archived_at');
    }

    public static function backfill(): void
    {
        DB::transaction(function (): void {
            $entry = self::contact()->lockForUpdate()->first();
            if ($entry) {
                self::sync($entry);
                self::verify();
            }
        });
    }

    // Called inside the same transaction as the shared contact draft and its revision.
    public static function sync(Entry $entry): void
    {
        if ($entry->kind !== 'settings' || $entry->slug !== 'kontak' || $entry->archived_at !== null) {
            return;
        }

        foreach (['draft', 'published'] as $slot) {
            $payload = $entry->{$slot};
            if ($payload === null) {
                $entry->states()->where('slot', $slot)->delete();

                continue;
            }
            $state = $entry->states()->updateOrCreate(['slot' => $slot], [
                'title' => $payload['title'] ?? null,
                'body' => $payload['body'] ?? null,
                'image_path' => $payload['image'] ?? null,
            ]);
            $profile = $state->agencyProfile()->updateOrCreate([], self::profileFields($payload));
            $social = $payload['social'] ?? [];
            $profile->socialMedia()->whereNotIn('platform', array_keys($social))->delete();
            $position = 0;
            foreach ($social as $platform => $url) {
                $profile->socialMedia()->updateOrCreate(['platform' => $platform], ['url' => $url, 'position' => ++$position]);
            }

            // Missing footer means live defaults. Do not materialize generated links or labels.
            if (isset($payload['footer'])) {
                self::syncFooter($profile, $payload['footer']);
            } else {
                $profile->footerMenu()->delete();
            }
        }
        $entry->unsetRelation('states')->unsetRelation('draftState')->unsetRelation('publishedState');
    }

    private static function profileFields(array $payload): array
    {
        return [
            'email' => $payload['email'] ?? null,
            'phone' => $payload['phone'] ?? null,
            'brand_image_path' => $payload['brand'] ?? null,
            'social_title' => $payload['social_title'] ?? null,
            'social_text' => $payload['social_text'] ?? null,
        ];
    }

    private static function menuFields(array $footer): array
    {
        return [
            'services_heading' => $footer['headings']['services'] ?? null,
            'documents_heading' => $footer['headings']['pst'] ?? null,
            'copyright' => $footer['copyright'] ?? null,
            'has_service_links' => isset($footer['services']),
            'has_document_links' => isset($footer['pst']),
        ];
    }

    private static function syncFooter(AgencyProfile $profile, array $footer): void
    {
        $menu = $profile->footerMenu()->updateOrCreate([], self::menuFields($footer));
        $targets = Entry::withTrashed()->whereIn('kind', ['layanan', 'pst'])->get(['id', 'slug', 'kind'])->keyBy('slug');
        foreach (self::GROUPS as $key => $group) {
            $rows = $footer[$key] ?? [];
            $menu->links()->where('group_key', $group)->where('position', '>', count($rows))->delete();
            foreach ($rows as $index => $row) {
                $slug = $row['slug'] ?? null;
                $url = $row['url'] ?? null;
                $target = filled($slug) ? $targets->get($slug) : null;
                if (filled($slug)) {
                    if ($target?->kind !== ($key === 'pst' ? 'pst' : 'layanan') || filled($url)) {
                        throw ValidationException::withMessages(['status' => 'Tujuan tautan footer tidak sesuai.']);
                    }
                } elseif (Validator::make(['url' => $url], ['url' => 'required|url:https|max:2048'])->fails()) {
                    throw ValidationException::withMessages(['status' => 'Gunakan tautan HTTPS untuk footer.']);
                }
                $menu->links()->updateOrCreate(['group_key' => $group, 'position' => $index + 1], [
                    'label' => $row['label'] ?? null, 'target_entry_id' => $target?->id, 'url' => $url,
                ]);
            }
        }

        $ids = [];
        foreach ($footer['excluded'] ?? [] as $index => $slug) {
            $document = $targets->get($slug);
            if ($document?->kind !== 'pst' || in_array($document->id, $ids, true)) {
                throw ValidationException::withMessages(['status' => 'Dokumen PST tidak ditemukan.']);
            }
            $ids[] = $document->id;
            $menu->exclusions()->updateOrCreate(['document_entry_id' => $document->id], ['position' => $index + 1]);
        }
        $menu->exclusions()->whereNotIn('document_entry_id', $ids)->delete();
    }

    // Keep optional keys absent when unset, including blank destinations on external links.
    private static function overlay(array $source, array $values): array
    {
        foreach ($values as $key => $value) {
            if ($value !== null || array_key_exists($key, $source)) {
                $source[$key] = $value;
            }
        }

        return $source;
    }

    public static function payload(EntryState $state, array $source): array
    {
        $profile = $state->agencyProfile;
        if (! $profile) {
            return $source;
        }
        $source = self::overlay($source, [
            'title' => $state->title, 'body' => $state->body, 'image' => $state->image_path,
            'email' => $profile->email, 'phone' => $profile->phone, 'brand' => $profile->brand_image_path,
            'social_title' => $profile->social_title, 'social_text' => $profile->social_text,
        ]);
        if (isset($source['social']) || $profile->socialMedia->isNotEmpty()) {
            $source['social'] = $profile->socialMedia->pluck('url', 'platform')->all();
        }
        $menu = $profile->footerMenu;
        if (! $menu) {
            return $source;
        }

        $footer = self::overlay($source['footer'] ?? [], ['copyright' => $menu->copyright]);
        if (isset($footer['headings']) || $menu->services_heading !== null || $menu->documents_heading !== null) {
            $footer['headings'] = self::overlay($footer['headings'] ?? [], [
                'services' => $menu->services_heading, 'pst' => $menu->documents_heading,
            ]);
        }
        foreach (self::GROUPS as $key => $group) {
            if (! ($key === 'services' ? $menu->has_service_links : $menu->has_document_links)) {
                continue;
            }
            $rows = [];
            foreach ($menu->links->where('group_key', $group) as $link) {
                $row = $footer[$key][$link->position - 1] ?? [];
                $rows[] = self::overlay($row, [
                    'label' => $link->label, 'url' => $link->url,
                    'slug' => $link->targetEntry?->slug ?? (($row['slug'] ?? null) === '' ? '' : null),
                ]);
            }
            $footer[$key] = $rows;
        }
        if (isset($footer['excluded']) || $menu->exclusions->isNotEmpty()) {
            $footer['excluded'] = $menu->exclusions->pluck('documentEntry.slug')->all();
        }
        $source['footer'] = $footer;

        return $source;
    }

    public static function verify(): array
    {
        $entry = self::contact()->with([
            'states.agencyProfile.socialMedia',
            'states.agencyProfile.footerMenu.links.targetEntry',
            'states.agencyProfile.footerMenu.exclusions.documentEntry',
        ])->first();
        $counts = [];
        if (! $entry) {
            return $counts;
        }
        foreach (['draft', 'published'] as $slot) {
            $payload = $entry->{$slot};
            $state = $entry->states->firstWhere('slot', $slot);
            if (! $state && $payload === null) {
                continue;
            }
            $profile = $state?->agencyProfile;
            $profileFields = self::profileFields($payload ?? []);
            if (! $profile || $payload === null
                || $state->title !== ($payload['title'] ?? null)
                || $state->body !== ($payload['body'] ?? null)
                || $state->image_path !== ($payload['image'] ?? null)
                || $profile->only(array_keys($profileFields)) !== $profileFields
                || $profile->socialMedia->pluck('url', 'platform')->all() !== ($payload['social'] ?? [])
                || $profile->socialMedia->contains(fn ($row, $i) => $row->position !== $i + 1)
                || ! self::matchesFooter($profile->footerMenu, $payload['footer'] ?? null)) {
                throw new RuntimeException("Settings mismatch in the {$slot} state.");
            }
            $counts[$slot] = [
                'social' => $profile->socialMedia->count(),
                'footer' => $profile->footerMenu ? 'custom' : 'default',
                'links' => $profile->footerMenu?->links->count() ?? 0,
                'exclusions' => $profile->footerMenu?->exclusions->count() ?? 0,
            ];
        }

        return $counts;
    }

    private static function matchesFooter(?FooterMenu $menu, ?array $footer): bool
    {
        if (! $menu || $footer === null) {
            return ! $menu && $footer === null;
        }
        $fields = self::menuFields($footer);
        if ($menu->only(array_keys($fields)) !== $fields
            || $menu->exclusions->pluck('documentEntry.slug')->all() !== ($footer['excluded'] ?? [])
            || $menu->exclusions->contains(fn ($row, $i) => $row->position !== $i + 1)) {
            return false;
        }
        foreach (self::GROUPS as $key => $group) {
            $links = $menu->links->where('group_key', $group)->values();
            $rows = $footer[$key] ?? [];
            if ($links->count() !== count($rows)) {
                return false;
            }
            foreach ($links as $index => $link) {
                $row = $rows[$index];
                if ($link->position !== $index + 1 || $link->label !== ($row['label'] ?? null)
                    || $link->targetEntry?->slug !== (($row['slug'] ?? '') ?: null)
                    || $link->url !== ($row['url'] ?? null)) {
                    return false;
                }
            }
        }

        return true;
    }
}
