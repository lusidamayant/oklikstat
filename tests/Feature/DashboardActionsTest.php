<?php

use App\Filament\Pages\DataStatistik;
use App\Filament\Pages\DokumenPst;
use App\Filament\Pages\IndikatorStatistik;
use App\Filament\Pages\KontenStatistik;
use App\Filament\Pages\Layanan;
use App\Filament\Widgets\PendingTasks;
use App\Models\Entry;
use App\Models\User;
use Database\Seeders\EntrySeeder;
use Livewire\Livewire;

it('opens permitted shortcuts and review links without changing content', function (string $role) {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['role' => $role]));
    $before = Entry::catalog()->all();
    $count = Entry::count();
    $revisions = DB::table('revisions')->count();
    $dashboard = $this->get('/admin')->assertOk()->assertSee('Perlu Ditindaklanjuti')->assertSee('Akses Cepat')
        ->assertSee('Lihat Website')->assertSee(DataStatistik::getUrl());
    foreach ([KontenStatistik::class, Layanan::class, DokumenPst::class, IndikatorStatistik::class] as $page) {
        $url = $page::getUrl(['create' => 1]);
        $dashboard->assertSee($url);
        $this->get($url)->assertOk()->assertSee('Kembali ke daftar');
    }
    $groups = Livewire::test(PendingTasks::class)->viewData('groups');
    expect(array_values(array_map(fn ($group) => count($group['items']), $groups)))->toBe([4, 2]);
    foreach ($groups as $group) {
        foreach ($group['items'] as $item) {
            $dashboard->assertSee($item['url']);
            $response = $this->get($item['url'])->assertOk()->assertSee('Ajukan tinjauan');
            $role === 'admin' ? $response->assertSee('Terbitkan') : $response->assertDontSee('Terbitkan');
        }
    }
    $this->get(DataStatistik::getUrl(['create' => 1]))->assertForbidden();
    $this->get(DokumenPst::getUrl(['edit' => Entry::whereKind('topik')->first()->id]))->assertNotFound();
    expect(Entry::catalog()->all())->toBe($before)->and(Entry::count())->toBe($count)
        ->and(DB::table('revisions')->count())->toBe($revisions);
})->with(['admin', 'editor']);

it('shows a single current task per record and keeps approvals and settings admin-only', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $editor = User::factory()->create(['role' => 'editor']);
    $this->actingAs($admin);
    Livewire::test(PendingTasks::class)->assertSee('Tidak ada tugas');
    $entry = Entry::create(['kind' => 'topik', 'slug' => 'uji', 'draft' => ['title' => 'Uji tugas', 'body' => 'Isi']]);
    $entry->change('submit', 0);
    $entry->replicate()->forceFill(['kind' => 'settings', 'slug' => 'kontak', 'submitted' => false, 'draft' => ['title' => 'Rahasia']])->save();
    $entry->replicate()->forceFill(['slug' => 'arsip', 'archived_at' => now(), 'draft' => ['title' => 'Arsip lama']])->save();
    $entry->replicate()->forceFill(['slug' => 'hapus', 'deleted_at' => now(), 'draft' => ['title' => 'Dihapus']])->save();
    Livewire::test(PendingTasks::class)->assertSee('Menunggu persetujuan')->assertSee('Uji tugas')
        ->assertSee('Rahasia')->assertDontSee('Arsip lama')->assertDontSee('Dihapus');
    $this->actingAs($editor);
    Livewire::test(PendingTasks::class)->assertDontSee('Uji tugas')->assertDontSee('Rahasia')->assertDontSee('Menunggu persetujuan');
    $this->actingAs($admin);
    $entry->change('return', 1);
    $this->actingAs($editor);
    Livewire::test(PendingTasks::class)->assertSee('Dikembalikan untuk revisi')->assertSee('Uji tugas')->assertDontSee('Rahasia');
    $entry->change('draft', 2, ['title' => 'Revisi']);
    Livewire::test(PendingTasks::class)->assertDontSee('Dikembalikan untuk revisi')->assertSee('Revisi');
});
