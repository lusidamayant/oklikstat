<?php

use App\Models\Entry;
use App\Models\User;
use Database\Seeders\EntrySeeder;

beforeEach(function () {
    config(['app.frontend_mode' => 'blade']);
});

it('isolates the Vue demo and keeps public URLs canonical', function () {
    $this->seed(EntrySeeder::class);
    $this->get('/')->assertOk()->assertDontSee('id="vue-portal"', false)->assertSee('class="hero"', false);
    $this->get('/vue')->assertOk()->assertSee('id="vue-portal"', false)
        ->assertSee('content="noindex"', false)->assertSee('rel="canonical" href="'.route('home').'"', false)
        ->assertViewHas('vueContent', fn (array $data): bool => $data['statistics']->contains('slug', 'inflasi')
            && $data['directory']['total'] > 9);
    $this->get('/vue/layanan')->assertRedirect(route('vue.home').'#layanan');
    $this->get('/vue/statistik?q=Penduduk')->assertOk()->assertSee('id="vue-portal"', false);
    $this->get('/vue?q[]=bad')->assertBadRequest();
    $this->get('/vue/panduan/katalog')->assertRedirect('https://blitarkab.bps.go.id/id/publication');
    $this->get('/vue/panduan/standar')->assertNotFound();
    $this->get('/sitemap.xml')->assertDontSee('/vue');
});

it('keeps guides in the selected frontend and excludes drafts', function () {
    $this->seed(EntrySeeder::class);
    $entry = Entry::factory()->create([
        'slug' => 'contoh', 'draft' => ['title' => 'Rahasia draf'], 'published' => ['title' => 'Contoh', 'body' => 'Panduan khusus'],
    ]);
    $this->get('/vue?q=Contoh')->assertViewHas('vueContent', fn (array $data): bool => $data['directory']['items']
        ->contains('href', route('vue.detail', $entry->slug)))->assertDontSee('Rahasia draf');
    $this->get('/vue/panduan/contoh')->assertOk()->assertSee('Panduan khusus')->assertDontSee('Rahasia draf')
        ->assertSee('rel="canonical" href="'.route('detail', 'contoh').'"', false);

    config(['app.frontend_mode' => 'vue']);
    $this->get('/')->assertOk()->assertSee('id="vue-portal"', false)->assertDontSee('noindex');
    $this->get('/panduan/contoh')->assertOk()->assertSee('id="vue-portal"', false)->assertSee('Panduan khusus');
    $this->get('/pratinjau/'.$entry->id)->assertForbidden();

    config(['app.frontend_mode' => 'unknown']);
    $this->get('/')->assertOk()->assertDontSee('id="vue-portal"', false);
});

it('renders usable search results before JavaScript starts', function (string $mode, string $prefix) {
    config(['app.frontend_mode' => $mode]);
    $this->seed(EntrySeeder::class);

    $this->get($prefix.'/?q=Penduduk&jenis=topik')->assertOk()
        ->assertSee('class="hero"', false)->assertSee('class="topic"', false)
        ->assertSee('action="'.url($prefix ?: '/').'#hasil"', false)
        ->assertSee('1 hasil')->assertSee('Kependudukan')->assertSee('Hapus filter');

    $this->get($prefix.'/?q=Penduduk&jenis=publikasi')->assertOk()->assertSee('Tidak ada hasil');
})->with(['Blade' => ['blade', ''], 'Vue' => ['vue', ''], 'demo' => ['blade', '/vue']]);

it('returns one page of public results with links in the current frontend', function (string $prefix) {
    $this->seed(EntrySeeder::class);
    Entry::factory()->create([
        'slug' => 'panduan-baru', 'draft' => ['title' => 'Rahasia draf'],
        'published' => ['title' => 'Panduan Baru', 'body' => 'Keterangan panduan'],
    ]);

    $this->getJson($prefix.'/direktori?page=2')->assertOk()
        ->assertJsonPath('data.page', 2)->assertJsonCount(9, 'data.items');
    $this->getJson($prefix.'/direktori?q=Panduan%20Baru&jenis=topik&page=99')->assertOk()
        ->assertJsonPath('data.page', 1)->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.items.0.href', url($prefix.'/panduan/panduan-baru'))
        ->assertJsonMissingPath('data.items.0.aliases')->assertJsonMissingPath('data.items.0.body')
        ->assertDontSee('Rahasia draf');
    $this->getJson($prefix.'/direktori?q[]=invalid')->assertBadRequest();
})->with(['standard' => [''], 'demo' => ['/vue']]);

it('keeps private file paths and staff drafts out of public Vue responses', function () {
    config(['app.frontend_mode' => 'vue']);
    $entry = Entry::factory()->create([
        'slug' => 'dokumen', 'kind' => 'pst',
        'published' => ['title' => 'Statistik terbaru', 'file' => 'private/terbit.pdf'],
        'draft' => ['title' => 'Dokumen rahasia', 'file' => 'private/draf.pdf'],
    ]);

    $this->getJson('/vue/direktori?q=Statistik')->assertOk()
        ->assertJsonPath('data.items.0.href', route('media', ['dokumen', 'file']))
        ->assertDontSee('terbit.pdf')->assertDontSee('draf.pdf');
    $this->get('/vue/panduan/dokumen')->assertMovedPermanently()->assertRedirect(route('media', ['dokumen', 'file']));
    $this->actingAs(User::factory()->create(['role' => 'editor']))
        ->get('/pratinjau/'.$entry->id)->assertOk()->assertSee('Dokumen rahasia')
        ->assertSee(route('media', ['dokumen', 'file', 'draft']))->assertDontSee('id="vue-portal"', false);
});

it('escapes published text and respects independent card and directory visibility', function () {
    $title = '</script><script>alert(123)</script>';
    Entry::factory()->create([
        'slug' => 'card-only',
        'published' => ['title' => $title, 'on_homepage' => true, 'in_search' => false],
    ]);
    Entry::factory()->create([
        'slug' => 'search-only',
        'published' => ['title' => 'Hanya pencarian', 'on_homepage' => false, 'in_search' => true],
    ]);

    $this->get('/vue')->assertOk()->assertSee($title)->assertDontSee($title, false)
        ->assertViewHas('vueContent', fn (array $data): bool => $data['statistics']->pluck('slug')->all() === ['card-only']);
    $this->getJson('/vue/direktori')->assertOk()->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.slug', 'search-only');
});
