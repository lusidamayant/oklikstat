<?php

use App\Filament\Pages\Beranda;
use App\Filament\Pages\DokumenPst;
use App\Filament\Pages\KontenStatistik;
use App\Filament\Pages\Layanan;
use App\Models\Entry;
use App\Models\User;
use Database\Seeders\EntrySeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('shows the website sections without changing the catalog or revisions', function () {
    $catalog = Entry::catalog()->all();
    $revisions = DB::table('revisions')->count();
    $this->get('/admin/beranda')->assertOk()->assertSee('Website')->assertSee('Judul utama')->assertSee('Konten Statistik')->assertSee('Dokumen PST');
    $this->get('/admin/konten-statistik')->assertOk()->assertSee('Pariwisata')->assertSee('Konten Statistik');
    $this->get('/admin/layanan')->assertOk()->assertSee('Desa Cantik');
    $this->get('/admin/dokumen-pst')->assertOk()->assertSee('Standar Pelayanan');
    Livewire::test(KontenStatistik::class)->assertCountTableRecords(12)
        ->filterTable('kind', 'topik')->assertCountTableRecords(10)
        ->searchTable('Inflasi')->assertCountTableRecords(1);
    Livewire::test(Layanan::class)->assertCountTableRecords(6);
    Livewire::test(DokumenPst::class)->filterTable('publication', 'draft')->assertCountTableRecords(4);
    Livewire::test(KontenStatistik::class)->searchTable('Kependudukan')->assertSee('Kependudukan')->assertDontSee('Desa Cantik');
    expect(Entry::catalog()->all())->toBe($catalog)
        ->and(DB::table('revisions')->count())->toBe($revisions);
});

it('edits just the homepage and keeps the live version until publication', function () {
    $home = Entry::whereSlug('beranda')->sole();
    $before = $home->published;
    Livewire::test(Beranda::class)->assertSet('entryId', $home->id)
        ->set('fields.title', 'Judul baru')->call('save')->assertHasNoErrors();
    expect($home->refresh()->draft['title'])->toBe('Judul baru')
        ->and($home->published)->toBe($before);
    $this->get('/')->assertDontSee('Judul baru');
    Livewire::test(Beranda::class)->call('open')->assertForbidden();
    Livewire::test(Beranda::class)->call('open', Entry::whereSlug('layanan')->value('id'))->assertNotFound();
});

it('scopes edits and sorting to the correct menu', function () {
    $service = Entry::whereSlug('desa')->sole();
    Livewire::test(KontenStatistik::class)->call('open', $service->id)->assertNotFound();
    Livewire::test(Beranda::class)->call('open', $service->id)->assertNotFound();
    Livewire::test(DokumenPst::class)->call('open')->set('kind', 'layanan')->call('save')->assertForbidden();
    Livewire::test(KontenStatistik::class)->call('reorder', $service->id, 0)->assertStatus(422);
    Livewire::test(Layanan::class)->assertActionHidden(TestAction::make('delete')->table($service))
        ->mountAction(TestAction::make('view')->table($service))->assertSchemaStateSet(['draft.title' => 'Desa Cantik'])->unmountAction()
        ->callAction('sort')->assertSet('sorting', true)->call('reorder', $service->id, 0)
        ->callAction('back')->callAction(TestAction::make('edit')->table($service))->assertSet('entryId', $service->id);
    expect($service->refresh()->draft['position'])->toBe(1)
        ->and(Entry::whereKind('topik')->sum('version'))->toBe(0);
});

it('allows recovery of added records and protects them from editor deletion', function () {
    Livewire::test(Layanan::class)->callAction('create')->assertSet('kind', 'layanan')
        ->set('fields.title', 'Layanan baru')->set('fields.url', 'https://example.org')
        ->call('save')->assertHasNoErrors();
    $service = Entry::where('required', false)->sole();
    $delete = TestAction::make('delete')->table($service);
    $admin = auth()->user();
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    Livewire::test(Layanan::class)->assertActionHidden($delete);
    $this->actingAs($admin);
    Livewire::test(Layanan::class)->callAction($delete);
    $this->assertSoftDeleted($service);
    Livewire::test(Layanan::class)->filterTable('trashed', false)->callAction(TestAction::make('restore')->table($service));
    $this->assertNotSoftDeleted($service);
});
