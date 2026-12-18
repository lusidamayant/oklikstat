<?php

use App\Filament\Pages\KontenStatistik;
use App\Models\Entry;
use App\Models\User;
use App\Support\FooterMenu;
use Database\Seeders\EntrySeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(EntrySeeder::class);
});

it('reads website states for the catalog and separate draft editor', function () {
    $entry = Entry::whereSlug('inflasi')->sole();
    $entry->draftState->update(['title' => 'Draft only', 'sort_order' => 1]);
    $entry->publishedState->update(['title' => 'Public statistics']);
    $entry->publishedState->statisticalContent->update(['url' => 'https://example.org/stat']);
    $catalog = Entry::catalog();
    expect($catalog['inflasi']['title'])->toBe('Public statistics')
        ->and($catalog['inflasi']['url'])->toBe('https://example.org/stat');
    $this->get('/')->assertOk()->assertDontSee('Draft only');
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    Livewire::test(KontenStatistik::class)->assertCanSeeTableRecords([$entry, Entry::whereSlug('kependudukan')->sole()], inOrder: true)
        ->searchTable('Draft only')->assertCanSeeTableRecords([$entry])
        ->call('open', $entry->id)->assertSet('fields.title', 'Draft only');
    config(['app.module_reads.website' => false]);
    expect(Entry::catalog()['inflasi']['title'])->toBe($entry->published['title']);
});

it('uses published assistant choices and observations without changing the response format', function () {
    $menu = Entry::whereSlug('menu')->sole();
    $menu->publishedState->assistantChoices->first()->update(['target_entry_id' => Entry::whereSlug('buku')->sole()->id]);
    $indicator = Entry::whereHas('publishedState.statisticalIndicator')->firstOrFail();
    $indicator->publishedState->statisticalIndicator->observations->first()->update(['value_text' => '123456,789']);
    $catalog = Entry::catalog();
    expect($catalog['menu']['choices'][0])->toBe('buku')
        ->and($catalog[$indicator->slug]['body'])->toContain('123456,789')
        ->and($catalog[$indicator->slug])->not->toHaveKey('series')
        ->and($indicator->draftContent['body'])->not->toContain('123456,789');
    config(['app.module_reads.assistant' => false]);
    expect(Entry::catalog()[$indicator->slug]['body'])->toBe($indicator->published['body']);
});

it('reads settings from the profile, social accounts and ordered footer records', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $entry = Entry::whereSlug('kontak')->sole();
    $footer = ['services' => [['label' => 'First', 'url' => 'https://example.org']], 'pst' => []];
    $entry->change('draft', 0, ['footer' => $footer] + $entry->draft);
    $entry->change('publish', 1);
    $profile = $entry->publishedState->agencyProfile;
    $profile->update(['phone' => '123456789']);
    $profile->footerMenu->links->sole()->update(['label' => 'New label']);
    $social = $profile->socialMedia->first();
    $social->update(['url' => 'https://example.org/social']);
    $contact = Entry::catalog()['kontak'];
    expect($contact['phone'])->toBe('123456789')
        ->and($contact['social'][$social->platform])->toBe('https://example.org/social')
        ->and($contact['footer']['services'][0]['label'])->toBe('New label')
        ->and($contact['footer']['pst'])->toBe([])
        ->and($entry->draftContent['footer'])->toBe($footer);
    config(['app.module_reads.settings' => false]);
    expect(Entry::catalog()['kontak']['footer'])->toBe($footer);
});

it('keeps custom footer key order, blank destinations, repeated targets and exclusions', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $entry = Entry::whereSlug('kontak')->sole();
    $footer = FooterMenu::fields($entry->draft, Entry::catalog());
    $footer['services'][] = ['label' => 'External', 'slug' => '', 'url' => 'https://example.org'];
    $footer['excluded'] = [array_pop($footer['pst'])['slug']];
    $draft = ['footer' => $footer, 'brand' => null, 'social' => ['TikTok' => null]] + $entry->draft;
    $entry->change('draft', 0, $draft);
    expect($entry->draftContent)->toBe($draft)->and(Entry::catalog()['kontak'])->not->toHaveKey('footer');
    $entry->change('publish', 1);
    expect($entry->publishedContent)->toBe($draft)->and(Entry::catalog()['kontak']['footer'])->toBe($footer);
});

it('preserves every original slot and catalog key with bounded eager loading', function () {
    $flags = config('app.module_reads');
    config(['app.module_reads' => array_fill_keys(array_keys($flags), false)]);
    $original = Entry::catalog()->all();
    config(['app.module_reads' => $flags]);
    DB::enableQueryLog();
    $entries = Entry::withContent()->get();
    foreach ($entries as $entry) {
        expect($entry->draftContent)->toBe($entry->draft)
            ->and($entry->publishedContent)->toBe($entry->published);
    }
    expect(count(DB::getQueryLog()))->toBeLessThan(25);
    DB::flushQueryLog();
    expect(Entry::catalog()->all())->toBe($original);
    expect(count(DB::getQueryLog()))->toBeLessThan(25);
    DB::disableQueryLog();
});
