<?php

use App\Filament\Pages\Beranda;
use App\Filament\Pages\KontenStatistik;
use App\Livewire\DirectorySearch;
use App\Models\Entry;
use App\Models\User;
use Database\Seeders\EntrySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('keeps the unused entries and revisions in a read-only archive', function () {
    $this->get('/admin/redaksi')->assertNotFound();
    $this->get('/admin/beranda')->assertDontSee('Redaksi')->assertSee('Arsip halaman dan FAQ');
    $archive = Entry::whereNotNull('archived_at')->get();
    $history = DB::table('revisions')->count();
    $this->seed(EntrySeeder::class);
    expect($archive)->toHaveCount(6)
        ->and(Entry::count())->toBe(70)
        ->and(DB::table('revisions')->count())->toBe($history)
        ->and(Entry::catalog()->only($archive->pluck('slug')->all()))->toBeEmpty();
    $faq = $archive->firstWhere('slug', 'cara-cari');
    Livewire::test(Beranda::class)->call('showArchive', $faq->id)->assertSee($faq->draft['body'])->assertSee('Sistem');
    Livewire::test(Beranda::class)->call('open', $faq->id)->assertNotFound();
    $this->get('/faq')->assertRedirect(route('home').'#bantuan');
});

it('publishes and restores independent homepage and search visibility', function () {
    $topic = Entry::whereSlug('kependudukan')->sole();
    $rev = DB::table('revisions')->where('entry_id', $topic->id)->value('id');
    $panel = Livewire::test(KontenStatistik::class)->call('open', $topic->id)
        ->assertSee('Riwayat perubahan')->assertSee('<table', false)->assertSee('Pulihkan')
        ->assertSet('fields.on_homepage', false)->assertSet('fields.in_search', true)
        ->set('fields.on_homepage', true)->set('fields.in_search', false)->call('save')->assertHasNoErrors();
    $this->get('/')->assertDontSee('<strong>Kependudukan</strong>', false);
    Livewire::test(DirectorySearch::class)->set('q', 'Kependudukan')->assertSee('Kependudukan');
    $panel->call('changeStatus', 'publish')->assertHasNoErrors();
    $this->get('/')->assertSee('<strong>Kependudukan</strong>', false);
    Livewire::test(DirectorySearch::class)->set('q', 'Kependudukan')->assertSee('Tidak ada hasil');
    $panel->call('changeStatus', 'restore', $rev)->assertHasNoErrors()->assertSet('fields.on_homepage', false)->assertSet('fields.in_search', true);
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    Livewire::test(KontenStatistik::class)->call('open', $topic->id)->assertSee('Riwayat perubahan')->assertDontSee('Pulihkan')
        ->call('changeStatus', 'restore', $rev)->assertForbidden();
});

it('shares the hero, statistics and SEO draft but keeps the service history independent', function () {
    Storage::fake('local');
    $home = Entry::whereSlug('beranda')->sole();
    $service = Entry::whereSlug('layanan')->sole();
    $panel = Livewire::test(Beranda::class)->set('fields.title', 'Judul contoh')
        ->call('selectTab', 'statistics')->set('fields.search_title', 'Cari contoh')
        ->call('selectTab', 'seo')->set('fields.meta', 'SEO contoh')
        ->set('shareImage', UploadedFile::fake()->image('share.png'))
        ->call('selectTab', 'services')->assertHasErrors('status')->assertSet('tab', 'seo')
        ->call('save')->assertHasNoErrors();
    $this->get('/')->assertDontSee('Judul contoh')->assertDontSee('Cari contoh');
    $this->get(route('preview', $home))->assertSee('Judul contoh')->assertSee('Cari contoh')->assertSee('SEO contoh')->assertSee('/media/beranda/share_image/draft');
    $panel->call('selectTab', 'services')->assertSet('entryId', $service->id)
        ->set('fields.title', 'Layanan contoh')->call('save')->assertHasNoErrors();
    $this->get(route('preview', $service))->assertSee('Layanan contoh')->assertDontSee('Judul contoh');
    $panel->call('changeStatus', 'publish')->assertHasNoErrors()->call('selectTab', 'hero')->assertSet('entryId', $home->id);
    $this->get('/')->assertSee('Layanan contoh')->assertDontSee('Judul contoh');
    $panel->call('changeStatus','publish')->assertHasNoErrors();
    $this->get('/')->assertSee('Layanan contoh')->assertSee('Cari contoh')->assertSee('/media/beranda/share_image');
});
