<?php

use App\Models\Entry;
use App\Models\Revision;
use App\Models\User;
use App\Support\AssistantStates;
use App\Support\PublishingService;
use App\Support\SettingsStates;
use App\Support\WebsiteStates;
use Database\Seeders\EntrySeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('reads original snapshots and retains attribution after soft deletion', function () {
    $this->seed(EntrySeeder::class);
    $entry = Entry::whereSlug('inflasi')->sole();
    $import = $entry->revisions()->sole();
    expect($import)->toBeInstanceOf(Revision::class)
        ->and($import->snapshot)->toBe($entry->published)
        ->and($import->user)->toBeNull()
        ->and($import->isRestorable())->toBeTrue();
    $editor = User::factory()->create(['role' => 'editor']);
    $this->actingAs($editor);
    $entry->change('draft', 0, ['title' => 'Updated']);
    $revision = $editor->revisions()->sole();
    $editor->delete();
    expect($revision->user->is($editor))->toBeTrue()
        ->and($revision->entry->is($entry))->toBeTrue()
        ->and($revision->isRestorable())->toBeFalse();
    expect(fn () => $revision->forceFill(['action' => 'publish'])->save())->toThrow(LogicException::class);
    expect(fn () => $import->delete())->toThrow(LogicException::class);
    expect($revision->fresh()->action)->toBe('draft')->and($import->fresh()->snapshot)->toBe($entry->published);
});

it('records exactly one event per transition and restores without rewriting the source', function () {
    $this->freezeTime();
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);
    $entry = Entry::factory()->create()->refresh();
    $initial = $entry->draft;
    $service = app(PublishingService::class);
    $service->apply($entry, 'publish', 0);
    $original = $entry->revisions()->sole();
    $entry->change('draft', 1, ['title' => 'New', 'body' => 'Text']);
    $entry->change('submit', 2);
    expect($entry->submitted)->toBeTrue()->and($entry->published)->toBe($initial);
    $entry->change('return', 3);
    expect($entry->submitted)->toBeFalse()->and($entry->published)->toBe($initial);
    $entry->change('publish', 4);
    $entry->change('withdraw', 5);
    $entry->change('restore', 6, revision: $original->id);
    expect($entry->version)->toBe(7)->and($entry->draft)->toBe($initial)->and($entry->published)->toBe($initial)
        ->and($entry->revisions()->orderBy('id')->pluck('action')->all())->toBe(['publish', 'draft', 'submit', 'return', 'publish', 'withdraw', 'restore'])
        ->and($original->fresh()->snapshot)->toBe($initial)
        ->and($entry->latestRevision->action)->toBe('restore')
        ->and($entry->latestRevision->user_id)->toBe($admin->id)
        ->and($entry->latestRevision->snapshot)->toBe($initial);
});

it('rejects stale, unauthorized, unknown and unrelated restore attempts without writing', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $editor = User::factory()->create(['role' => 'editor']);
    $this->actingAs($admin);
    $entry = Entry::factory()->create()->refresh();
    $other = Entry::factory()->create();
    $other->change('publish', 0);
    $entry->change('draft', 0, ['title' => 'Draft']);
    $before = $entry->getRawOriginal();
    expect(fn () => $entry->change('restore', 1))->toThrow(ModelNotFoundException::class);
    expect(fn () => $entry->change('restore', 1, revision: $other->latestRevision->id))->toThrow(ModelNotFoundException::class);
    expect(fn () => $entry->change('restore', 1, revision: $entry->latestRevision->id))->toThrow(ModelNotFoundException::class);
    expect(fn () => $entry->change('import', 1))->toThrow(HttpException::class);
    expect(fn () => $entry->change('unknown', 1))->toThrow(HttpException::class);
    expect(fn () => $entry->change('draft', 0, ['title' => 'Stale']))->toThrow(ValidationException::class);
    $this->actingAs($editor);
    expect(fn () => $entry->change('publish', 1))->toThrow(AuthorizationException::class);
    expect($entry->fresh()->getRawOriginal())->toBe($before)->and(Revision::count())->toBe(2);
});

it('preserves history but blocks writes to archived and soft-deleted entries', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $entry = Entry::factory()->create();
    $entry->change('publish', 0);
    $revision = $entry->latestRevision;
    $entry->forceFill(['archived_at' => now()])->save();
    expect(fn () => $entry->change('restore', 1, revision: $revision->id))->toThrow(HttpException::class);
    $entry->delete();
    expect(fn () => $entry->change('publish', 1))->toThrow(ModelNotFoundException::class);
    expect($revision->fresh()->entry->trashed())->toBeTrue()
        ->and($entry->revisions()->sole()->snapshot)->toBe($entry->published);
});

it('refuses to publish an unreadable historical snapshot', function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $entry = Entry::whereSlug('kontak')->sole();
    $before = $entry->getRawOriginal();
    Revision::query()->whereKey($entry->latestRevision->id)->update(['snapshot' => 'null']);
    expect(fn () => $entry->change('restore', 0, revision: $entry->latestRevision->id))->toThrow(ValidationException::class);
    expect($entry->fresh()->getRawOriginal())->toBe($before)->and($entry->revisions()->count())->toBe(1);
});

it('rolls back source, projections and history if the revision insert fails', function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $count = Revision::count();
    Revision::creating(fn () => false);
    foreach (['inflasi', 'menu', 'kontak'] as $slug) {
        $entry = Entry::whereSlug($slug)->sole();
        $before = $entry->getRawOriginal();
        expect(fn () => $entry->change('draft', 0, ['title' => 'Failed'] + $entry->draft))->toThrow(RuntimeException::class);
        expect($entry->fresh()->getRawOriginal())->toBe($before);
    }
    expect(Revision::count())->toBe($count)
        ->and(WebsiteStates::verify()['draft'])->toBe(24)
        ->and(AssistantStates::verify()['draft']['menus'])->toBe(6)
        ->and(SettingsStates::verify()['draft']['social'])->toBe(3);
});
