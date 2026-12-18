<?php

use App\Models\Assistant\AssistantChoice;
use App\Models\Assistant\AssistantMenu;
use App\Models\Assistant\DataCategory;
use App\Models\Assistant\StatisticalData;
use App\Models\Assistant\StatisticalIndicator;
use App\Models\Entry;
use App\Models\EntryState;
use App\Models\User;
use App\Support\AssistantStates;
use App\Support\PstContent;
use App\Support\WebsiteStates;
use Database\Seeders\EntrySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('backfills both assistant slots repeatedly without changing the source records or Website states', function () {
    $tables = ['entries', 'revisions', 'users', 'roles', 'permissions', 'model_has_roles', 'role_has_permissions', 'model_has_permissions'];
    $snapshot = fn () => collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->get()->toJson()]);
    $before = $snapshot();
    $catalog = Entry::catalog()->all();
    $migration = require database_path('migrations/2026_12_14_181946_backfill_assistant_states.php');
    $migration->down();
    expect(EntryState::count())->toBe(46)->and(DataCategory::count())->toBe(0);
    $migration->up();
    $ids = StatisticalData::orderBy('id')->pluck('id')->all();
    AssistantStates::backfill();

    $totals = ['menus' => 6, 'categories' => 5, 'indicators' => 28, 'choices' => 38, 'observations' => 106];
    expect(AssistantStates::verify())->toBe(['categories' => 5, 'draft' => $totals, 'published' => $totals])
        ->and(EntryState::count())->toBe(124)
        ->and(AssistantMenu::count())->toBe(12)
        ->and(AssistantChoice::count())->toBe(76)
        ->and(StatisticalIndicator::count())->toBe(56)
        ->and(StatisticalData::count())->toBe(212)
        ->and(StatisticalData::orderBy('id')->pluck('id')->all())->toBe($ids)
        ->and(WebsiteStates::verify())->toBe(['draft' => 24, 'published' => 20])
        ->and(Entry::catalog()->all())->toBe($catalog)
        ->and($snapshot()->all())->toBe($before->all());
    $this->artisan('oklikstat:verify-assistant-states')->assertSuccessful();
});

it('follows the original menu order and preserves every published reply and raw number', function () {
    $root = Entry::whereSlug('menu')->sole()->publishedState;
    expect($root->assistantMenu->entryState->is($root))->toBeTrue()
        ->and($root->assistantChoices->pluck('targetEntry.slug')->all())->toBe(['data', 'buku', 'rekomendasi', 'konsultasi', 'pengaduan']);
    $data = $root->assistantChoices->first()->targetEntry;
    expect($data->incomingChoices()->count())->toBe(2)
        ->and($data->publishedState->assistantChoices->pluck('targetEntry.slug')->all())->toBe(array_keys(PstContent::CATEGORIES));
    $latest = [];
    foreach (PstContent::CATEGORIES as $slug => $name) {
        $category = Entry::whereSlug($slug)->sole()->dataCategory;
        expect($category->name)->toBe($name);
        foreach ($category->indicators()->whereHas('entryState', fn ($q) => $q->where('slot', 'published'))->get() as $indicator) {
            $reply = $indicator->entryState->entry->published;
            expect(PstContent::indicator($indicator->series())['body'])->toBe($reply['body']);
            $latest[] = $indicator->observations->max('year');
        }
    }
    expect(array_count_values($latest))->toBe([2023 => 26, 2020 => 2]);
    $row = StatisticalData::where('value_text', '1.588,79')->firstOrFail();
    expect($row->indicator->category->entry->slug)->toBe('pst-a1');
});

it('synchronizes structured edits, publication, withdrawal and restore in one transaction', function () {
    $sample = Entry::whereSlug('pst-a1-1')->sole();
    $series = PstContent::series($sample->draft);
    $entry = Entry::factory()->create(['kind' => 'assistant', 'slug' => 'pst-a1-example', 'draft' => PstContent::indicator($series)])->refresh();
    $entry->change('draft', 0, $entry->draft);
    $entry->change('publish', 1);
    $revision = DB::table('revisions')->where('entry_id', $entry->id)->where('action', 'publish')->value('id');
    $series['values'] = [['year' => 2025, 'value' => '12,50']];
    $entry->change('draft', 2, PstContent::indicator($series));
    expect($entry->draftState->statisticalIndicator->observations->sole()->value_text)->toBe('12,50')
        ->and($entry->publishedState->statisticalIndicator->observations)->toHaveCount(4);
    $entry->change('publish', 3);
    expect($entry->publishedState->statisticalIndicator->observations->sole()->year)->toBe(2025);
    $entry->change('withdraw', 4);
    expect($entry->publishedState)->toBeNull()->and($entry->draftState->statisticalIndicator->observations)->toHaveCount(1);
    $entry->change('restore', 5, revision: $revision);
    expect($entry->publishedState->statisticalIndicator->observations)->toHaveCount(4)
        ->and(AssistantStates::verify()['published']['observations'])->toBe(110)
        ->and(DB::table('revisions')->where('entry_id', $entry->id)->count())->toBe(6);
});

it('rejects missing choice targets atomically and detects mismatched annual data', function () {
    $menu = Entry::whereSlug('menu')->sole();
    $before = $menu->draft;
    $history = DB::table('revisions')->count();
    expect(fn () => $menu->change('draft', 0, ['choices' => ['unknown']] + $before))->toThrow(ValidationException::class);
    expect($menu->refresh()->draft)->toBe($before)->and($menu->draftState->assistantChoices)->toHaveCount(5)
        ->and(DB::table('revisions')->count())->toBe($history);
    StatisticalData::first()->update(['value_text' => '0,00 changed']);
    $this->artisan('oklikstat:verify-assistant-states')->assertFailed();
    AssistantStates::backfill();
    $this->artisan('oklikstat:verify-assistant-states')->assertSuccessful();
});
