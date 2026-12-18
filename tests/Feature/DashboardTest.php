<?php

use App\Models\Entry;
use App\Models\User;
use Database\Seeders\EntrySeeder;

it('shows the signed-in user and statistics for accessible content', function (string $role, int $published) {
    $this->seed(EntrySeeder::class);
    $this->actingAs(User::factory()->create(['name' => 'Dian', 'role' => $role]));

    $response = $this->get('/admin')->assertOk()->assertSee('Selamat datang kembali, Dian!')
        ->assertSeeInOrder(['Konten Terbit', 'Belum Terbit', 'Menunggu Persetujuan', 'Perubahan Draf']);

    preg_match_all('/class="fi-wi-stats-overview-stat-value">\s*(\d+)/', $response->getContent(), $matches);
    expect($matches[1])->toBe([(string) $published, '4', '0', '0']);

    foreach (['published', 'unpublished', 'submitted', 'changed'] as $status) {
        $response->assertSee('/admin?status='.$status);
    }
    $this->get('/admin?status=unpublished')->assertOk()->assertSee('Standar Pelayanan')->assertDontSee('Inflasi');
})->with([['admin', 60], ['editor', 59]]);

it('filters live, changed and submitted content independently and protects settings', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $entry = Entry::create(['kind' => 'topik', 'slug' => 'test', 'draft' => ['title' => 'Judul baru']]);
    $entry->forceFill(['published' => ['title' => 'Judul lama'], 'submitted' => true])->save();
    $entry->replicate()->forceFill(['slug' => 'arsip', 'draft' => ['title' => 'Arsip lama'], 'archived_at' => now()])->save();
    $entry->replicate()->forceFill(['slug' => 'hapus', 'draft' => ['title' => 'Data terhapus'], 'deleted_at' => now()])->save();
    $entry->replicate()->forceFill(['slug' => 'kontak', 'kind' => 'settings', 'draft' => ['title' => 'Data internal']])->save();

    $this->get('/admin?status=published')->assertOk()->assertSee('Judul lama')->assertDontSee('Judul baru');
    foreach (['changed', 'submitted'] as $filter) {
        $this->get('/admin?status='.$filter)->assertOk()->assertSee('Judul baru')->assertSee('Data internal')
            ->assertDontSee('Arsip lama')->assertDontSee('Data terhapus');
    }
    $this->get('/admin?status=unpublished')->assertDontSee('Judul baru');
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    $this->get('/admin?status=changed')->assertOk()->assertSee('Judul baru')->assertDontSee('Data internal');
    $this->get('/admin?status=unknown')->assertOk()->assertDontSee('Judul baru');
});
