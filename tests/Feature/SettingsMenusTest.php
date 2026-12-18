<?php

use App\Filament\Pages\Akun;
use App\Filament\Pages\MediaSosial;
use App\Filament\Pages\MenuFooter;
use App\Filament\Pages\ProfilInstansi;
use App\Models\Entry;
use App\Models\User;
use Database\Seeders\EntrySeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('shows all four settings pages exclusively to administrators without changing records', function () {
    $before = Entry::catalog()->all();
    $history = DB::table('revisions')->count();
    $pages = ['profil-instansi', 'menu-footer', 'media-sosial', 'akun'];
    foreach ($pages as $path) {
        $this->get('/admin/'.$path)->assertOk()->assertSee('Pengaturan')->assertSee('Profil Instansi')->assertSee('Menu Footer')->assertSee('Media Sosial');
    }
    Livewire::test(MenuFooter::class)->assertCount('fields.services', 6)->assertCount('fields.pst', 4)
        ->assertSet('fields.services.1.label', 'Potik')->assertSet('fields.services.5.label', 'Sepaham');
    expect(Entry::catalog()->all())->toBe($before)->and(DB::table('revisions')->count())->toBe($history);
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    foreach ($pages as $path) {
        $this->get('/admin/'.$path)->assertForbidden();
    }
    $this->get(route('preview', Entry::whereSlug('kontak')->sole()))->assertForbidden();
});

it('keeps changes scoped to their form, previews the combined draft and detects stale versions', function () {
    $contact = Entry::whereSlug('kontak')->sole();
    $old = $contact->published;
    $stale = Livewire::test(MediaSosial::class);
    Livewire::test(ProfilInstansi::class)->set('fields.title', 'BPS Uji')->set('fields.email', 'uji@example.org')
        ->set('fields.social.Facebook', 'https://example.org/other')->call('save')->assertHasNoErrors();
    expect($contact->refresh()->draft['social'])->toBe($old['social']);
    $stale->call('save')->assertHasErrors('status');
    Livewire::test(MediaSosial::class)->set('fields.social.Facebook', 'javascript:alert(1)')->call('save')->assertHasErrors('fields.social.Facebook')
        ->set('fields.social.Facebook', 'https://example.org/facebook')->set('fields.phone', '628123456789')->call('save')->assertHasNoErrors();
    $panel = Livewire::test(MenuFooter::class)->call('moveLink', 'services', 1, -1)->call('addLink', 'services')
        ->set('fields.services.6.label', 'Tautan uji')->set('fields.services.6.url', 'http://example.org')
        ->call('save')->assertHasErrors('fields.services.6.url')
        ->set('fields.services.6.url', 'https://example.org')->call('save')->assertHasNoErrors();
    expect($contact->refresh()->published)->toBe($old);
    $this->get('/')->assertDontSee('Tautan uji')->assertDontSee('uji@example.org');
    $this->get(route('preview', $contact))->assertOk()->assertSee('uji@example.org')->assertSee('Tautan uji')
        ->assertSee('https://example.org/facebook')->assertSee('https://wa.me/628123456789');
    $panel->call('changeStatus', 'publish')->assertHasNoErrors();
    $this->get('/')->assertSeeInOrder(['Potik', 'Website BPS', 'Tautan uji'])->assertSee('uji@example.org');
    $panel->call('changeStatus', 'restore', DB::table('revisions')->where('entry_id', $contact->id)->where('action', 'import')->value('id'))->assertHasNoErrors();
    expect($contact->refresh()->published)->toBe($old);
});

it('protects both uploaded logos until publication', function () {
    Storage::fake('local');
    $panel = Livewire::test(ProfilInstansi::class)->set('image', UploadedFile::fake()->image('bps.png'))
        ->set('brand', UploadedFile::fake()->image('brand.png'))->call('save')->assertHasNoErrors();
    foreach (['brand', 'image'] as $field) {
        $this->get('/media/kontak/'.$field)->assertNotFound();
        $this->get('/media/kontak/'.$field.'/draft')->assertOk();
    }
    $panel->call('changeStatus', 'publish')->assertHasNoErrors();
    $this->get('/')->assertSee('/media/kontak/brand')->assertSee('/media/kontak/image');
    $panel->set('removeBrand', true)->call('save')->assertHasNoErrors()->call('changeStatus', 'publish')->assertHasNoErrors();
    $this->get('/')->assertSee('oklikstat-logo.png')->assertSee('/media/kontak/image');
});

it('protects the signed in administrator and supports account recovery', function () {
    $admin = auth()->user();
    $editor = User::factory()->create(['role' => 'editor']);
    Livewire::test(Akun::class)->assertActionHidden(TestAction::make('delete')->table($admin))
        ->callAction(TestAction::make('edit')->table($admin), ['role' => 'inactive'])->assertHasNoActionErrors()
        ->searchTable($editor->email)->assertCanSeeTableRecords([$editor])
        ->callAction(TestAction::make('delete')->table($editor));
    expect($admin->refresh()->role)->toBe('admin');
    $this->assertSoftDeleted($editor);
    Livewire::test(Akun::class)->filterTable('trashed', false)->callAction(TestAction::make('restore')->table($editor));
    $this->assertNotSoftDeleted($editor);
});

it('previews settings with the published hero and follows document publication', function () {
    Storage::fake('local');
    Storage::disk('local')->put('hero.png', 'hero');
    $home = Entry::whereSlug('beranda')->sole();
    $home->change('draft', $home->version, ['image' => 'hero.png', 'alt' => 'Hero'] + $home->draft);
    $home->change('publish', $home->version);
    $home->change('draft', $home->version, ['title' => 'Judul sementara'] + $home->draft);
    $contact = Entry::whereSlug('kontak')->sole();
    $this->get(route('preview', $contact))->assertOk()->assertSee('/media/beranda/image')->assertDontSee('/media/beranda/image/draft')->assertDontSee('Judul sementara');
    Livewire::test(MenuFooter::class)->call('save')->assertHasNoErrors()->call('changeStatus', 'publish')->assertHasNoErrors();
    $doc = Entry::whereSlug('standar')->sole();
    $doc->change('draft', $doc->version, ['url' => 'https://example.org/pst'] + $doc->draft);
    $doc->change('publish',$doc->version);
    $this->get('/')->assertSee('https://example.org/pst')->assertSee('Potik')->assertSee('Sepaham');
});
