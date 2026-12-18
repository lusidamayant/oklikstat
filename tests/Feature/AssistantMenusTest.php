<?php

use App\Filament\Pages\DataStatistik;
use App\Filament\Pages\IndikatorStatistik;
use App\Filament\Pages\KategoriData;
use App\Filament\Pages\MenuAsisten;
use App\Livewire\Assistant;
use App\Models\Entry;
use App\Models\User;
use App\Support\PstContent;
use Database\Seeders\EntrySeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('shows four scoped assistant tables and preserves the original replies', function () {
    $before = Entry::catalog();
    $history = DB::table('revisions')->count();
    foreach (['menu-asisten', 'kategori-data', 'indikator-statistik', 'data-statistik'] as $slug) {
        $this->get('/admin/'.$slug)->assertOk()->assertSee('Asisten PST');
    }
    Livewire::test(MenuAsisten::class)->assertCountTableRecords(6)->assertActionHidden('create');
    Livewire::test(KategoriData::class)->assertCountTableRecords(5)->assertActionHidden('create');
    Livewire::test(IndikatorStatistik::class)->assertCountTableRecords(28)->filterTable('category', 'pst-a3')->assertCountTableRecords(7);
    Livewire::test(DataStatistik::class)->assertCountTableRecords(28)->searchTable('Luas Wilayah')->assertCountTableRecords(1)->assertSee('1.588,79');
    $categories = $before['data']['choices'];
    expect($categories)->toBe(array_keys(PstContent::CATEGORIES));
    $count = 0;
    foreach ($categories as $slug) {
        $group = $before[$slug];
        expect($group['title'])->toEndWith(PstContent::CATEGORIES[$slug]);
        foreach ($group['choices'] as $indicator) {
            $series = PstContent::series($before[$indicator]);
            $count += count($series['values']);
            expect(PstContent::indicator($series)['body'])->toBe($before[$indicator]['body']);
        }
    }
    $catalog = clone $before;
    PstContent::syncChoices($catalog);
    expect($catalog->all())->toBe($before->all())
        ->and($count)->toBe(106)
        ->and(Entry::catalog()->all())->toBe($before->all())
        ->and(DB::table('revisions')->count())->toBe($history);
});

it('protects fixed categories and scopes edits to their module', function () {
    $category = Entry::whereSlug('pst-a1')->sole();
    Livewire::test(KategoriData::class)->call('open')->assertForbidden();
    Livewire::test(MenuAsisten::class)->call('open', $category->id)->assertNotFound();
    Livewire::test(DataStatistik::class)->call('open', $category->id)->assertNotFound();
    Livewire::test(MenuAsisten::class)->call('open', Entry::whereSlug('data')->value('id'))->set('fields.body', '1. Lainnya')
        ->call('save')->assertHasErrors('fields.body');
    Livewire::test(KategoriData::class)->call('open', $category->id)->set('fields.prompt', 'Pilih indikator')
        ->call('save')->assertHasNoErrors()->call('changeStatus', 'publish')->assertHasNoErrors();
    expect($category->refresh()->published['choices'])->toBe(['pst-a1-1'])
        ->and($category->published['body'])->toContain('Pilih indikator');
    Livewire::test(IndikatorStatistik::class)->callAction('create')->set('fields.category', 'pst-a6')->call('save')->assertHasErrors('fields.category');
});

it('edits annual values in a shared draft with review, conflict checks and restore', function () {
    $item = Entry::whereSlug('pst-a2-1')->sole();
    $revision = DB::table('revisions')->where('entry_id', $item->id)->value('id');
    $admin = auth()->user();
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    $metadata = Livewire::test(IndikatorStatistik::class)->call('open', $item->id);
    Livewire::test(DataStatistik::class)->callAction(TestAction::make('edit')->table($item))->assertSee('Tambah tahun')
        ->call('addYear')->set('fields.values.4.year', '2023')->set('fields.values.4.value', '1.300.001')
        ->call('save')->assertHasErrors('fields.values.4.year')
        ->set('fields.values.4.year', '2024')->call('save')->assertHasNoErrors()
        ->call('changeStatus', 'submit')->assertHasNoErrors()->call('changeStatus', 'publish')->assertForbidden();
    $metadata->call('save')->assertHasErrors('status');
    expect($item->refresh()->published['body'])->not->toContain('1.300.001');
    $this->actingAs($admin);
    $panel = Livewire::test(DataStatistik::class)->call('open', $item->id)->call('changeStatus', 'publish')->assertHasNoErrors();
    Livewire::test(Assistant::class)->call('choose', 'A')->call('choose', '2')->call('choose', '1')->assertSee('2024 : 1.300.001 Jiwa');
    $panel->call('changeStatus', 'restore', $revision)->assertHasNoErrors()->assertCount('fields.values', 4);
    expect($item->refresh()->published['body'])->not->toContain('1.300.001');
});

it('adds an indicator to an existing menu only after publication', function () {
    $panel = Livewire::test(IndikatorStatistik::class)->callAction('create')
        ->set('fields.category', 'pst-a1')->set('fields.name', 'Contoh')->set('fields.unit', 'Km²')
        ->set('fields.source', 'Sumber contoh')->set('fields.values.0.year', '2024')->set('fields.values.0.value', '12,50')
        ->call('save')->assertHasNoErrors();
    expect(Entry::catalog()['pst-a1']['choices'])->toHaveCount(1);
    $panel->call('changeStatus', 'publish')->assertHasNoErrors();
    Livewire::test(Assistant::class)->call('choose', 'A')->call('choose', '1')->assertSee('2. Contoh')
        ->call('choose', '2')->assertSee('2024 : 12,50 Km²');
    Livewire::test(KategoriData::class)->call('open', Entry::whereSlug('pst-a1')->value('id'))->assertSee('2. Contoh');
    $panel->call('changeStatus', 'withdraw')->assertHasNoErrors();
    expect(Entry::catalog()['pst-a1']['choices'])->toHaveCount(1);
});
