<?php

use App\Models\Entry;
use App\Models\EntryState;
use App\Models\Settings\AgencyProfile;
use App\Models\Settings\FooterExclusion;
use App\Models\Settings\FooterLink;
use App\Models\Settings\FooterMenu;
use App\Models\Settings\SocialMedia;
use App\Models\User;
use App\Support\FooterMenu as FooterDefaults;
use App\Support\SettingsStates;
use Database\Seeders\EntrySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('rebuilds only settings without copying defaults or changing the catalog, history or access data', function () {
    $tables = ['entries', 'revisions', 'users', 'roles', 'permissions', 'model_has_roles', 'role_has_permissions', 'model_has_permissions', 'data_categories'];
    $snapshot = fn () => collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->get()->toJson()])->all();
    $before = $snapshot();
    $catalog = Entry::catalog()->all();
    $migration = require database_path('migrations/2026_12_14_182642_backfill_settings_states.php');
    $migration->down();
    expect(EntryState::count())->toBe(122)->and(SocialMedia::count())->toBe(0);
    $migration->up();
    $ids = SocialMedia::orderBy('id')->pluck('id')->all();
    SettingsStates::backfill();
    $contact = Entry::whereSlug('kontak')->sole();
    $profile = $contact->publishedState->agencyProfile;
    expect(EntryState::count())->toBe(124)
        ->and(AgencyProfile::count())->toBe(2)
        ->and(SocialMedia::count())->toBe(6)
        ->and(SocialMedia::orderBy('id')->pluck('id')->all())->toBe($ids)
        ->and($profile->entryState->entry->is($contact))->toBeTrue()
        ->and($profile->socialMedia->pluck('url', 'platform')->all())->toBe($contact->published['social'])
        ->and($profile->socialMedia->first()->agencyProfile->is($profile))->toBeTrue()
        ->and($profile->phone)->toBe($contact->published['phone'])
        ->and(FooterMenu::count())->toBe(0)
        ->and($snapshot())->toBe($before)
        ->and(Entry::catalog()->all())->toBe($catalog);
    $this->get('/')->assertSee(FooterDefaults::COPYRIGHT)->assertSee('https://wa.me/'.$profile->phone);
    $this->artisan('oklikstat:verify-settings-states')->assertSuccessful();
});

it('preserves custom links, repeated destinations and exclusions across the shared publication lifecycle', function () {
    $entry = Entry::whereSlug('kontak')->sole();
    $revision = DB::table('revisions')->where('entry_id', $entry->id)->where('action', 'import')->value('id');
    $footer = FooterDefaults::fields($entry->draft, Entry::catalog());
    $footer['services'][] = ['label' => 'Example', 'slug' => '', 'url' => 'https://example.org/footer'];
    $footer['excluded'] = [array_pop($footer['pst'])['slug']];
    $draft = ['footer' => $footer, 'social' => ['TikTok' => null], 'social_title' => 'Uji', 'brand' => null] + $entry->draft;
    $entry->change('draft', 0, $draft);

    $menu = $entry->draftState->agencyProfile->footerMenu;
    $services = $menu->links->where('group_key', 'services')->values();
    expect($services->pluck('targetEntry.slug')->all())->toBe(['bps', 'pojok', 'desa', 'romantik', 'sektoral', 'bps', null])
        ->and($services->last()->url)->toBe('https://example.org/footer')
        ->and($services->last()->footerMenu->is($menu))->toBeTrue()
        ->and($menu->exclusions->sole()->documentEntry->slug)->toBe('kompensasi')
        ->and($menu->agencyProfile->socialMedia->sole()->url)->toBeNull()
        ->and($entry->publishedState->agencyProfile->footerMenu)->toBeNull();
    $this->get('/')->assertDontSee('https://example.org/footer');

    $entry->change('publish', 1);
    $this->get('/')->assertSee('https://example.org/footer');
    $ids = FooterLink::orderBy('id')->pluck('id')->all();
    SettingsStates::backfill();
    expect(FooterLink::orderBy('id')->pluck('id')->all())->toBe($ids)
        ->and(Entry::whereSlug('bps')->sole()->footerLinks()->count())->toBe(4)
        ->and(Entry::whereSlug('kompensasi')->sole()->footerExclusions()->count())->toBe(2)
        ->and(SettingsStates::verify()['published'])->toBe(['social' => 1, 'footer' => 'custom', 'links' => 10, 'exclusions' => 1]);

    $entry->change('restore', 2, revision: $revision);
    expect(FooterMenu::count())->toBe(0)->and(FooterLink::count())->toBe(0)
        ->and(FooterExclusion::count())->toBe(0)->and(SocialMedia::count())->toBe(6);
    $this->get('/')->assertDontSee('https://example.org/footer')->assertSee(FooterDefaults::COPYRIGHT);
});

it('distinguishes intentionally empty lists from inherited lists and detects mismatches', function () {
    $entry = Entry::whereSlug('kontak')->sole();
    $entry->change('draft', 0, ['footer' => ['services' => []], 'social' => []] + $entry->draft);
    $profile = $entry->draftState->agencyProfile;
    expect($profile->footerMenu->has_service_links)->toBeTrue()
        ->and($profile->footerMenu->has_document_links)->toBeFalse()
        ->and($profile->socialMedia)->toBeEmpty()
        ->and($entry->publishedState->agencyProfile->socialMedia)->toHaveCount(3);
    $profile->update(['phone' => '0000']);
    $this->artisan('oklikstat:verify-settings-states')->assertFailed();
    SettingsStates::backfill();
    $this->artisan('oklikstat:verify-settings-states')->assertSuccessful();
});

it('rolls back invalid links without changing settings or revisions', function (array $link) {
    $entry = Entry::whereSlug('kontak')->sole();
    $before = $entry->draft;
    $count = DB::table('revisions')->count();
    $draft = ['phone' => '628100000000', 'footer' => ['services' => [$link]]] + $before;
    expect(fn () => $entry->change('draft', 0, $draft))->toThrow(ValidationException::class);
    expect($entry->refresh()->draft)->toBe($before)
        ->and($entry->draftState->agencyProfile->phone)->toBe($before['phone'])
        ->and(FooterMenu::count())->toBe(0)
        ->and(DB::table('revisions')->count())->toBe($count);
})->with([
    [['slug' => 'missing']],
    [['slug' => 'standar']],
    [['slug' => 'bps', 'url' => 'https://example.org']],
    [['url' => 'http://example.org']],
]);
