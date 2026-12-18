<?php

use App\Models\Entry;
use App\Models\EntryState;
use App\Models\User;
use App\Models\Website\HomepageSection;
use App\Models\Website\Service;
use App\Models\Website\ServiceDocument;
use App\Models\Website\StatisticalContent;
use App\Support\WebsiteStates;
use Database\Seeders\EntrySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

it('backfills existing Website records twice without changing the original catalog or history', function () {
    Entry::withoutEvents(fn () => $this->seed(EntrySeeder::class));
    expect(EntryState::whereHas('entry', fn ($query) => $query->whereIn('kind', ['page', ...array_keys(Entry::TYPES)]))->count())->toBe(0);
    $before = Entry::catalog()->all();
    $original = DB::table('entries')->orderBy('id')->get()->toJson();
    $history = DB::table('revisions')->orderBy('id')->get()->toJson();

    WebsiteStates::backfill();
    $ids = EntryState::orderBy('id')->pluck('id')->all();
    WebsiteStates::backfill();

    expect(WebsiteStates::verify())->toBe(['draft' => 24, 'published' => 20])
        ->and(EntryState::orderBy('id')->pluck('id')->all())->toBe($ids)
        ->and(HomepageSection::count())->toBe(4)
        ->and(StatisticalContent::count())->toBe(24)
        ->and(Service::count())->toBe(12)
        ->and(ServiceDocument::count())->toBe(4)
        ->and(Entry::whereKind('faq')->has('states')->count())->toBe(0)
        ->and(Entry::whereKind('settings')->has('states')->count())->toBe(1)
        ->and(Entry::whereKind('assistant')->has('states')->count())->toBe(39)
        ->and(Entry::whereNotNull('archived_at')->has('states')->count())->toBe(0)
        ->and(Entry::whereSlug('beranda')->sole()->draftState->homepageSection->section)->toBe('hero')
        ->and(Entry::whereSlug('layanan')->sole()->publishedState->homepageSection->section)->toBe('services')
        ->and(Entry::whereSlug('standar')->sole()->publishedState)->toBeNull()
        ->and(Entry::whereSlug('ipm')->sole()->publishedState->statisticalContent->show_on_homepage)->toBeNull()
        ->and(Entry::catalog()->all())->toBe($before)
        ->and(DB::table('entries')->orderBy('id')->get()->toJson())->toBe($original)
        ->and(DB::table('revisions')->orderBy('id')->get()->toJson())->toBe($history);
});

it('keeps a private draft separate through submission, publication, withdrawal and restoration', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $entry = Entry::factory()->create()->refresh();
    $entry->change('publish', 0);
    $revision = DB::table('revisions')->where('entry_id', $entry->id)->sole();
    $first = $entry->published;
    $next = ['title' => 'Pengujian', 'body' => 'Panduan', 'position' => '7', 'date' => '2026-12-15',
        'on_homepage' => false, 'in_search' => true, 'alt' => null, 'extra' => ['key' => 'original']];
    $entry->change('draft', 1, $next);
    $entry->change('submit', 2);
    expect(WebsiteStates::payload($entry, 'published'))->toBe($first)
        ->and(WebsiteStates::payload($entry, 'draft'))->toBe($next)
        ->and($entry->draftState->statisticalContent->show_on_homepage)->toBeFalse()
        ->and($entry->draftState->sort_order)->toBe(7)
        ->and($entry->draftState->publication_date->toDateString())->toBe('2026-12-15');
    $entry->change('publish', 3);
    expect(WebsiteStates::payload($entry, 'published'))->toBe($next);
    $entry->change('withdraw', 4);
    expect($entry->publishedState)->toBeNull()->and(StatisticalContent::count())->toBe(1);
    $entry->change('restore', 5, revision: $revision->id);
    expect(WebsiteStates::payload($entry, 'published'))->toBe($first)
        ->and(WebsiteStates::payload($entry, 'draft'))->toBe($first)
        ->and(DB::table('revisions')->count())->toBe(6);
    $entry->delete();
    expect(StatisticalContent::first()->entryState->entry->trashed())->toBeTrue();
    $entry->restore();
    expect(WebsiteStates::verify())->toBe(['draft' => 1, 'published' => 1]);
});

it('rolls back an unsuccessful projection alongside the original write', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $entry = Entry::factory()->create()->refresh();
    $original = $entry->draft;
    EntryState::updating(fn () => throw new RuntimeException('Projection failed'));
    expect(fn () => $entry->change('draft', 0, ['title' => 'Rejected']))->toThrow(RuntimeException::class, 'Projection failed');
    expect($entry->refresh()->draft)->toBe($original)->and($entry->version)->toBe(0)
        ->and($entry->draftState->title)->toBe($original['title'])
        ->and(DB::table('revisions')->count())->toBe(0);
});

it('keeps fresh installations in sync and detects a mismatched model', function () {
    $this->seed();
    $this->artisan('oklikstat:verify-website-states')->expectsOutput('Verified 24 draft and 20 published Website states.')->assertSuccessful();
    $document = Entry::whereSlug('standar')->sole();
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    expect(fn () => $document->change('publish', 0))->toThrow(ValidationException::class);
    $document->draftState->serviceDocument->update(['url' => 'https://example.org']);
    $this->artisan('oklikstat:verify-website-states')->assertFailed();
    WebsiteStates::backfill();
    expect($document->refresh()->draftState->serviceDocument->url)->toBeNull();
});
