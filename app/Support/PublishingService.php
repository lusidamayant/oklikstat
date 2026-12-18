<?php

namespace App\Support;

use App\Models\Entry;
use App\Models\Revision;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class PublishingService
{
    public const STATUS_ACTIONS = ['submit', 'publish', 'return', 'restore', 'withdraw'];

    public function apply(Entry $entry, string $action, int $version, ?array $draft = null, ?int $revision = null): void
    {
        abort_unless($action === 'draft' || in_array($action, self::STATUS_ACTIONS, true), 404);

        DB::transaction(function () use ($entry, $action, $version, $draft, $revision): void {
            $current = Entry::query()->lockForUpdate()->findOrFail($entry->getKey());
            abort_if($current->archived_at !== null, 403);
            Gate::authorize(in_array($action, ['draft', 'submit'], true) ? 'edit' : 'publish', $current);
            if ($version !== $current->version) {
                throw ValidationException::withMessages(['status' => 'Konten telah berubah. Buka ulang sebelum menyimpan.']);
            }

            if ($action === 'restore') {
                $snapshot = $current->revisions()->whereIn('action', Revision::RESTORABLE_ACTIONS)
                    ->findOrFail($revision)->snapshot;
                if (! is_array($snapshot) || array_is_list($snapshot)) {
                    throw ValidationException::withMessages(['status' => 'Data revisi tidak valid dan tidak dapat dipulihkan.']);
                }
                $current->draft = $snapshot;
            } elseif ($action === 'draft' && $draft !== null) {
                $current->draft = $draft;
            }

            if (in_array($action, ['publish', 'restore', 'submit'], true)) {
                $this->validateDestination($current);
            }
            if ($action === 'withdraw') {
                $this->withdraw($current);
            } elseif (in_array($action, ['publish', 'restore'], true)) {
                $current->published = $current->draft;
            }
            $current->submitted = $action === 'submit';
            $current->version++;
            if (! $current->save()) {
                throw new RuntimeException('Could not save the entry.');
            }

            match ($current->kind) {
                'assistant' => AssistantStates::sync($current),
                'settings' => SettingsStates::sync($current),
                default => WebsiteStates::sync($current),
            };
            Revision::record($current, $action, auth()->id());
        });

        $entry->refresh();
    }

    private function withdraw(Entry $entry): void
    {
        if ($entry->required || Entry::where('kind', 'assistant')->whereJsonContains('published->choices', $entry->slug)->exists()) {
            throw ValidationException::withMessages(['status' => 'Tujuan wajib atau masih digunakan oleh asisten.']);
        }
        $entry->published = null;
    }

    private function validateDestination(Entry $entry): void
    {
        $data = $entry->draft;
        if ($entry->kind === 'pst' && empty($data['url']) && empty($data['file'])) {
            throw ValidationException::withMessages(['status' => 'Dokumen PST memerlukan tautan resmi atau PDF.']);
        }
        if (isset(Entry::TYPES[$entry->kind]) && empty($data['url']) && empty($data['file']) && empty($data['body'])) {
            throw ValidationException::withMessages(['status' => 'Lengkapi tautan, dokumen, atau panduan.']);
        }
        foreach (['image', 'file', 'brand', 'share_image'] as $field) {
            if (! empty($data[$field]) && ! Storage::disk('local')->exists($data[$field])) {
                throw ValidationException::withMessages(['status' => 'Berkas tidak ditemukan.']);
            }
        }
        if ($entry->kind === 'assistant') {
            $catalog = Entry::catalog();
            $catalog[$entry->slug] = $data + ['kind' => 'assistant'];
            $this->checkPath($catalog, $entry->slug, []);
        }
    }

    private function checkPath(Collection $catalog, string $slug, array $visited): void
    {
        $item = $catalog->get($slug);
        if (! $item || in_array($slug, $visited, true) || ! in_array($item['kind'], ['assistant', ...array_keys(Entry::TYPES)], true)) {
            throw ValidationException::withMessages(['status' => 'Pilihan asisten hilang atau membentuk siklus: '.$slug]);
        }
        if ($item['kind'] === 'assistant' && empty($item['choices']) && empty($item['body']) && empty($item['url'])) {
            throw ValidationException::withMessages(['status' => 'Lengkapi jawaban atau pilihan asisten.']);
        }
        foreach ($item['choices'] ?? [] as $next) {
            $this->checkPath($catalog, $next, [...$visited, $slug]);
        }
    }
}
