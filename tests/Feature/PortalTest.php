<?php

use App\Filament\Pages\Akun;
use App\Filament\Pages\DokumenPst;
use App\Filament\Pages\KontenStatistik;
use App\Filament\Pages\MenuAsisten;
use App\Livewire\Assistant;
use App\Livewire\DirectorySearch;
use App\Models\Entry;
use App\Models\User;
use Database\Seeders\EntrySeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('keeps imported destinations unique and private drafts out of public pages', function () {
    $this->seed(EntrySeeder::class);
    $count = Entry::count();
    $this->seed(EntrySeeder::class);
    expect(Entry::count())->toBe($count);
    $this->get('/')->assertOk()->assertSee('Inflasi')->assertSee('Maklumat Pelayanan')->assertSee('© 2024 BPS Kabupaten Blitar. Semua Hak Dilindungi.');
    $this->get('/statistik?q=Penduduk&jenis=topik')->assertOk()->assertSee('Kependudukan')->assertSee('noindex')->assertSee('id="directory-dialog"', false);
    $this->get('/statistik?q=xyz123')->assertSee('Tidak ada hasil');
    $this->get('/sitemap.xml')->assertOk()->assertSee(route('home'))->assertDontSee('/statistik')->assertDontSee('/admin');
    $this->get('/panduan/standar')->assertNotFound();
    $this->get('/panduan/katalog')->assertMovedPermanently()->assertRedirect('https://blitarkab.bps.go.id/id/publication');
    $this->get('/statistik?q[]=test')->assertBadRequest();
    $this->get('/admin/login')->assertOk()->assertSee('noindex');
});

it('keeps draft files private and restores previous published versions', function () {
    Storage::fake('local');
    Storage::disk('local')->put('first.pdf', 'first');
    Storage::disk('local')->put('next.pdf', 'next');
    $editor = User::factory()->create(['role' => 'editor']);
    $admin = User::factory()->create(['role' => 'admin']);
    $entry = Entry::factory()->create(['kind' => 'pst', 'draft' => ['title' => 'Standar', 'file' => 'first.pdf']]);
    $url = '/media/'.$entry->slug.'/file';
    $this->get($url)->assertNotFound();
    $this->get('/pratinjau/'.$entry->id)->assertForbidden();
    $this->actingAs($editor)->get('/pratinjau/'.$entry->id)->assertOk();
    $entry->change('submit', 0);
    expect(fn () => $entry->change('publish', 1))->toThrow(AuthorizationException::class);
    $this->actingAs($admin);
    $entry->change('publish', 1);
    $revision = DB::table('revisions')->where('action', 'publish')->value('id');
    $entry->change('draft', 2, ['title' => 'Baru', 'file' => 'next.pdf']);
    $this->get($url)->assertStreamedContent('first');
    expect(fn () => $entry->change('publish', 2))->toThrow(ValidationException::class);
    $entry->change('publish', 3);
    $this->get($url)->assertStreamedContent('next');
    $entry->change('withdraw', 4);
    $this->get($url)->assertNotFound();
    $entry->change('restore', 5, revision: $revision);
    $this->get($url)->assertStreamedContent('first');
});

it('allows editors to submit guidance and reserves publishing for administrators', function () {
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    $this->get('/admin/akun')->assertForbidden();
    $this->get('/admin/konten-statistik')->assertOk();
    Livewire::test(KontenStatistik::class)->call('open')->set('fields.title', 'Panduan data')->set('fields.body', 'Panduan khusus')
        ->call('save')->assertHasNoErrors()->call('changeStatus', 'submit')->assertHasNoErrors()
        ->call('changeStatus', 'publish')->assertForbidden();
    $entry = Entry::sole();
    expect($entry->submitted)->toBeTrue();
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->get('/admin/akun')->assertOk();
    Livewire::test(KontenStatistik::class)->call('open', $entry->id)->call('changeStatus', 'publish')->assertHasNoErrors();
    $this->get('/panduan/'.$entry->slug)->assertSee('Panduan khusus');
    $this->get('/sitemap.xml')->assertSee($entry->slug);
});

it('supports assistant shortcuts and recovery', function () {
    $this->seed(EntrySeeder::class);
    Livewire::test(Assistant::class)->call('choose', 'A')->assertSee('Kependudukan')
        ->call('choose', '2')->assertSee('II. Kependudukan')->call('choose', '1')->assertSee('1.253.550 Jiwa')->call('choose', 'kembali')
        ->call('choose', 'kembali')->assertSee('Kemiskinan')
        ->call('choose', 'zzz')->assertHasErrors('input')
        ->call('choose', 'menu')->assertSee('Pengaduan');
});

it('allows draft sorting without changing the public order', function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    $topic = Entry::whereSlug('pendidikan')->firstOrFail();
    Livewire::test(KontenStatistik::class)->call('reorder', $topic->id, 0)->assertHasNoErrors();
    expect($topic->refresh()->draft['position'])->toBe(1);
    $this->get('/')->assertSeeInOrder(['Pariwisata', 'Pendidikan']);
});

it('rejects incomplete document and cyclic assistant publication', function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $menu = Entry::whereSlug('data')->firstOrFail();
    Livewire::test(MenuAsisten::class)->call('open', $menu->id)->set('fields.choices', 'menu')
        ->call('save')->assertHasErrors('fields.choices');
    $menu->change('draft', $menu->version, ['choices' => ['menu']] + $menu->draft);
    expect(fn () => $menu->change('publish', $menu->version))->toThrow(ValidationException::class);
    expect($menu->refresh()->published['choices'])->toContain('pst-a2');
    Livewire::test(DokumenPst::class)->call('open', Entry::whereSlug('standar')->value('id'))
        ->call('changeStatus', 'publish')->assertHasErrors('status');
});

it('validates uploaded documents and protects the preview until publication', function () {
    Storage::fake('local');
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $panel = Livewire::test(DokumenPst::class)->call('open')->set('fields.title', 'Dokumen contoh')
        ->set('file', UploadedFile::fake()->create('standar.pdf', 100, 'application/pdf'))
        ->call('save')->assertHasNoErrors();
    $entry = Entry::sole();
    $path = '/media/'.$entry->slug.'/file';
    $this->get($path)->assertNotFound();
    $this->get($path.'/draft')->assertOk();
    $panel->call('changeStatus', 'publish')->assertHasNoErrors();
    $this->get($path)->assertOk();
});

it('restricts settings and account actions and supports deactivation', function () {
    $this->seed(EntrySeeder::class);
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);
    $panel = Livewire::test(Akun::class)->callAction('create', [
        'name' => 'Editor', 'email' => 'editor@example.org', 'password' => fake()->password(14, 20),
    ])->assertHasNoActionErrors();
    $editor = User::whereEmail('editor@example.org')->firstOrFail();
    expect($editor->role)->toBe('editor');
    $this->actingAs($editor);
    Livewire::test(KontenStatistik::class)->call('open', Entry::whereSlug('kontak')->value('id'))->assertNotFound();
    $this->actingAs($admin);
    $panel->callAction(TestAction::make('edit')->table($editor), ['role' => 'inactive'])->assertHasNoActionErrors();
    $this->actingAs($editor->refresh())->get('/admin/konten-statistik')->assertForbidden();
});

it('filters live results and resets pagination when the query changes', function () {
    $this->seed(EntrySeeder::class);
    Livewire::test(DirectorySearch::class)
        ->call('setPage', 2)
        ->set('q', 'Penduduk')
        ->assertSet('paginators.page', 1)
        ->assertSee('Kependudukan')
        ->assertDontSee('Pariwisata')
        ->set('jenis', 'publikasi')
        ->assertSee('Tidak ada hasil')
        ->call('clearFilters')
        ->assertSet('q', '')
        ->assertSet('jenis', '')
        ->assertSee('Pariwisata');
});
