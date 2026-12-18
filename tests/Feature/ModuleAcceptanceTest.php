<?php

use App\Livewire\Assistant;
use App\Models\Entry;
use App\Models\Revision;
use App\Models\User;
use Database\Seeders\EntrySeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(EntrySeeder::class);
});

it('reaches every original PST response through the published shortcuts and back button', function () {
    $original = Entry::whereKind('assistant')->whereNull('archived_at')->whereNotNull('published')
        ->get()->pluck('published', 'slug');
    $chat = Livewire::test(Assistant::class);
    $visited = [];
    $visit = function (string $slug) use (&$visit, &$visited, $original, $chat): void {
        expect($visited)->not->toHaveKey($slug);
        $visited[$slug] = true;
        $reply = $original->get($slug);
        $chat->assertViewHas('current', fn ($current) => $current['slug'] === $slug && $current['body'] === $reply['body']);
        foreach ($reply['choices'] as $index => $target) {
            $key = $slug === 'menu' ? chr(65 + $index) : (string) ($index + 1);
            $chat->call('choose', $key)->assertHasNoErrors();
            $visit($target);
            $chat->call('choose', 'kembali')->assertViewHas('current', fn ($current) => $current['slug'] === $slug);
        }
    };
    $visit('menu');
    expect($visited)->toHaveCount(39)->and(array_diff_key($original->all(), $visited))->toBeEmpty();
});

it('keeps edits made during fallback and rejects a stale editor after switching back', function (string $module, string $slug) {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $entry = Entry::whereSlug($slug)->sole();
    $stale = $entry->fresh();
    $before = Entry::catalog()->all();
    $history = Revision::count();
    $import = $entry->revisions()->where('action', 'import')->sole();
    $draft = ['title' => 'Fallback change'] + $entry->draft;
    config(["app.module_reads.$module" => false]);
    $entry->change('draft', $entry->version, $draft);
    expect(Entry::catalog()->all())->toBe($before);
    $entry->change('publish', $entry->version);
    $during = Entry::catalog()->all();
    expect($during[$slug]['title'])->toBe('Fallback change');
    config(["app.module_reads.$module" => true]);
    expect(fn () => $stale->change('draft', $stale->version, $stale->draft))->toThrow(ValidationException::class);
    expect(Entry::catalog()->all())->toBe($during)
        ->and($entry->fresh()->publishedContent)->toBe($draft)
        ->and(Revision::count())->toBe($history + 2);
    $entry->change('restore', $entry->version, revision: $import->id);
    expect(Entry::catalog()->all())->toBe($before)
        ->and($import->fresh()->snapshot)->toBe($import->snapshot)
        ->and(Revision::count())->toBe($history + 3);
})->with([
    'Website' => ['website', 'inflasi'],
    'Asisten PST' => ['assistant', 'menu'],
    'Pengaturan' => ['settings', 'kontak'],
]);
