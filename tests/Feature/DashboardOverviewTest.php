<?php

use App\Filament\Widgets\AssistantOverview;
use App\Filament\Widgets\WebsiteOverview;
use App\Models\Entry;
use App\Models\User;
use Database\Seeders\EntrySeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'editor']));
});

it('summarizes the original website and annual data without changing the catalog', function () {
    $this->seed(EntrySeeder::class);
    $before = Entry::catalog()->all();
    $this->get('/admin')->assertOk()->assertSee('Ringkasan Website')->assertSee('Ringkasan Asisten PST');
    Livewire::test(WebsiteOverview::class)
        ->assertViewHas('visibility', [8, 4, 0])
        ->assertViewHas('services', 6)->assertViewHas('documents', 4)
        ->assertViewHas('publishedDocuments', 0)->assertViewHas('homePublished', true);
    Livewire::test(AssistantOverview::class)
        ->assertViewHas('menus', 6)->assertViewHas('categories', 5)
        ->assertViewHas('distribution', fn ($counts) => array_values($counts) === [1, 6, 7, 8, 6])
        ->assertViewHas('observations', 106)
        ->assertViewHas('years', fn ($years) => array_map('count', $years) === [2023 => 26, 2020 => 2]);
    expect(Entry::catalog()->all())->toBe($before);
});

it('uses published visibility and excludes archived, deleted and unpublished statistics', function () {
    $entry = Entry::create(['slug' => 'sample', 'kind' => 'topik', 'draft' => ['on_homepage' => true]]);
    $entry->forceFill(['published' => ['on_homepage' => false, 'in_search' => false]])->save();
    $entry->replicate()->forceFill(['slug' => 'hidden', 'archived_at' => now()])->save();
    $entry->replicate()->forceFill(['slug' => 'deleted', 'deleted_at' => now()])->save();
    $entry->replicate()->forceFill(['slug' => 'draft', 'published' => null])->save();
    Livewire::test(WebsiteOverview::class)->assertViewHas('visibility', [0, 0, 1])
        ->assertViewHas('statistics', 2)->assertViewHas('homePublished', false);
});

it('groups structured observations by the latest published year and handles empty data', function () {
    Livewire::test(WebsiteOverview::class)->assertViewHas('visibility', [0, 0, 0]);
    Livewire::test(AssistantOverview::class)->assertViewHas('years', []);
    $entry = Entry::create(['slug' => 'pst-a2-test', 'kind' => 'assistant', 'draft' => []]);
    $entry->forceFill(['published' => ['series' => ['name' => 'Uji', 'values' => [['year' => 2025], ['year' => 2024]]]]])->save();
    $entry->replicate()->forceFill(['slug' => 'pst-a2-draft', 'published' => null])->save();
    $entry->replicate()->forceFill(['slug' => 'pst-a2-invalid', 'published' => ['body' => 'Invalid']])->save();
    Livewire::test(AssistantOverview::class)->assertViewHas('observations', 2)
        ->assertViewHas('years', [2025 => ['Uji']])->assertSee('Uji')->assertSee('1 indikator tidak dapat dibaca');
});
