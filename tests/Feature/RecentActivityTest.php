<?php

use App\Filament\Pages\KontenStatistik;
use App\Filament\Widgets\RecentActivity;
use App\Models\Entry;
use App\Models\Revision;
use App\Models\User;
use Database\Seeders\EntrySeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

it('shows historical titles and attribution in the dashboard without exposing snapshot data', function () {
    $this->travelTo(now()->setDate(2026, 12, 15)->setTime(3, 45));
    $admin = User::factory()->create(['role' => 'admin']);
    $author = User::factory()->create(['role' => 'editor', 'name' => 'Editor Lama']);
    $originalTitle = "\u{1F4CA} Imported title";
    $entry = Entry::factory()->create(['draft' => ['title' => $originalTitle, 'body' => 'Private snapshot body']]);
    Revision::record($entry, 'import', null);
    $this->actingAs($author);
    $entry->change('draft', 0, ['title' => 'Updated title', 'body' => 'Private snapshot body']);
    $author->delete();
    $this->actingAs($admin);
    $entry->change('publish', 1);
    $before = Entry::catalog()->all();
    $this->get('/admin')->assertOk()->assertSee('Aktivitas Terbaru');
    $this->get('/admin?status=published')->assertDontSee('Aktivitas Terbaru');
    Livewire::test(RecentActivity::class)
        ->assertSeeInOrder(['Terbit', 'Draf', 'Impor'])
        ->assertSee('Updated title')->assertSee($originalTitle)
        ->assertSee('Editor Lama')->assertSee('Sistem')->assertSee('10:45')
        ->assertSee(KontenStatistik::getUrl(['edit' => $entry->id]))
        ->assertDontSee('Private snapshot body')->assertDontSee($author->email);
    expect(Revision::count())->toBe(3)->and(Entry::catalog()->all())->toBe($before);
});

it('scopes activity before limiting results and excludes archived and deleted entries', function () {
    $this->freezeTime();
    $role = Role::create(['name' => 'Petugas dokumen']);
    $role->givePermissionTo('website.documents');
    $user = User::factory()->create(['role' => $role->name]);
    $this->actingAs($user);
    $document = Entry::factory()->create(['kind' => 'pst']);
    foreach (range(1, 11) as $index) {
        $document->change('draft', $index - 1, ['title' => "Document [$index]"]);
    }
    $archived = Entry::factory()->create(['kind' => 'pst', 'draft' => ['title' => 'Archived document']]);
    Revision::record($archived, 'import', null);
    $archived->forceFill(['archived_at' => now()])->save();
    $deleted = Entry::factory()->create(['kind' => 'pst', 'draft' => ['title' => 'Deleted document']]);
    Revision::record($deleted, 'import', null);
    $deleted->delete();
    $private = Entry::factory()->create(['draft' => ['title' => 'Hidden statistics']]);
    foreach (range(1, 10) as $index) {
        Revision::record($private, 'import', null);
    }
    $widget = Livewire::test(RecentActivity::class)
        ->assertSeeInOrder(['Document [11]', 'Document [10]', 'Document [2]'])
        ->assertDontSee('Document [1]')->assertDontSee('Hidden statistics')
        ->assertDontSee('Archived document')->assertDontSee('Deleted document');
    expect($widget->instance()->getTableRecords())->toHaveCount(10);
    $user->givePermissionTo('website.statistics');
    Livewire::test(RecentActivity::class)->assertSee('Hidden statistics');
});

it('keeps settings history private and opens only permitted entry pages', function () {
    $this->seed(EntrySeeder::class);
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);
    $settings = Entry::whereSlug('kontak')->sole();
    $settings->change('draft', 0, ['title' => 'Restricted profile'] + $settings->draft);
    Livewire::test(RecentActivity::class)->assertSee('Restricted profile')->assertSee('/admin/profil-instansi');
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    Livewire::test(RecentActivity::class)->assertDontSee('Restricted profile')->assertDontSee('/admin/profil-instansi')
        ->assertSee('Sistem')->assertSee('/admin/menu-asisten');
});

it('denies direct access without an active module grant and shows an empty state for permitted users', function () {
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    Livewire::test(RecentActivity::class)->assertSee('Belum ada aktivitas');
    $role = Role::create(['name' => 'Publisher']);
    $role->givePermissionTo('content.publish');
    $this->actingAs(User::factory()->create(['role' => $role->name]));
    $this->get('/admin')->assertOk()->assertDontSee('Aktivitas Terbaru');
    Livewire::test(RecentActivity::class)->assertForbidden();
    $inactive = User::factory()->create(['role' => 'inactive']);
    $inactive->givePermissionTo('website.documents');
    $this->actingAs($inactive);
    Livewire::test(RecentActivity::class)->assertForbidden();
});
