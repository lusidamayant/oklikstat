<?php

use App\Filament\Pages\Akun;
use App\Filament\Pages\HakAkses;
use App\Filament\Resources\Pages\ManageRoles;
use App\Models\Entry;
use App\Models\User;
use App\Support\PortalAccess;
use Database\Seeders\EntrySeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('assigns the selected role when creating an account', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    Role::create(['name' => 'Petugas PST']);
    Livewire::test(Akun::class)->callAction('create', [
        'name' => 'Dian', 'email' => 'dian@example.org', 'password' => fake()->password(14, 20), 'role' => $role,
    ])->assertHasNoActionErrors();

    $account = User::whereEmail('dian@example.org')->sole();
    expect($account->role)->toBe($role)->and($account->getRoleNames()->all())->toBe([$role]);
})->with(['admin', 'inactive', 'Petugas PST']);

it('rejects missing or unknown roles before creating an account', function (?string $role) {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    Livewire::test(Akun::class)->callAction('create', [
        'name' => 'Dian', 'email' => 'dian@example.org', 'password' => fake()->password(14, 20), 'role' => $role,
    ])->assertHasActionErrors(['role']);
    $this->assertDatabaseMissing('users', ['email' => 'dian@example.org']);
})->with([null, 'unknown']);

it('backfills the existing accounts including trashed accounts without rewriting the users', function () {
    $users = collect(['admin', 'editor', 'inactive', 'editor'])->map(fn ($role) => User::factory()->create(['role' => $role]));
    $users->last()->delete();
    $before = DB::table('users')->orderBy('id')->get()->toJson();
    DB::table('model_has_roles')->delete();
    $migration = require database_path('migrations/2026_12_14_174829_map_existing_user_roles.php');
    $migration->up();
    $migration->up();
    expect(DB::table('users')->orderBy('id')->get()->toJson())->toBe($before);
    foreach ($users as $user) {
        expect($user->refresh()->getRoleNames()->all())->toBe([$user->role]);
    }
    expect($users[0]->getAllPermissions())->toHaveCount(count(PortalAccess::PERMISSIONS))
        ->and($users[1]->getAllPermissions())->toHaveCount(5)
        ->and($users[2]->getAllPermissions())->toBeEmpty();
});

it('only exposes the access menus to administrators and protects built-in roles', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->get('/admin')->assertOk()->assertSeeInOrder(['Akun', 'Peran', 'Hak Akses']);
    $this->get('/admin/peran')->assertOk()->assertSee('Administrator')->assertSee('Nonaktif');
    $this->get('/admin/hak-akses')->assertOk()->assertSee('Kelola Asisten PST');
    $roles = Livewire::test(ManageRoles::class);
    foreach (Role::all() as $role) {
        $roles->assertActionHidden(TestAction::make('edit')->table($role))
            ->assertActionHidden(TestAction::make('delete')->table($role));
    }
    Livewire::test(HakAkses::class)->assertActionHidden(TestAction::make('assign')->table(Permission::findByName('access.manage')));
    foreach (['editor', 'inactive'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));
        foreach (['peran', 'hak-akses', 'akun'] as $page) {
            $this->get('/admin/'.$page)->assertForbidden();
        }
    }
});

it('creates, assigns and updates a scoped role across both menus', function () {
    $this->seed(EntrySeeder::class);
    $admin = User::factory()->create(['role' => 'admin']);
    $editor = User::factory()->create(['role' => 'editor']);
    $this->actingAs($admin);
    $documents = Permission::findByName('website.documents');
    Livewire::test(ManageRoles::class)->callAction('create', ['name' => 'Petugas PST', 'permissions' => [$documents->id]])->assertHasNoActionErrors();
    $role = Role::findByName('Petugas PST');
    expect($role->hasPermissionTo($documents))->toBeTrue();
    Livewire::test(Akun::class)->callAction(TestAction::make('edit')->table($editor), ['role' => $role->name])->assertHasNoActionErrors();
    expect($editor->refresh()->getRoleNames()->all())->toBe(['Petugas PST']);
    Livewire::test(ManageRoles::class)->assertActionHidden(TestAction::make('delete')->table($role));
    $this->actingAs($editor);
    $this->get('/admin')->assertOk()->assertSee('Tambah Dokumen PST')->assertDontSee('Tambah Layanan')
        ->assertDontSee('Ringkasan Asisten PST')->assertDontSee('Visibilitas konten statistik terbit');
    $this->get('/admin/dokumen-pst')->assertOk();
    foreach (['konten-statistik', 'profil-instansi', 'data-statistik', 'peran', 'hak-akses', 'akun'] as $page) {
        $this->get('/admin/'.$page)->assertForbidden();
    }
    $document = Entry::whereSlug('standar')->sole();
    expect($editor->can('publish', $document))->toBeFalse();
    $this->actingAs($admin);
    $publish = Permission::findByName('content.publish');
    Livewire::test(HakAkses::class)->callAction(TestAction::make('assign')->table($publish), ['roles' => [$role->id]])->assertHasNoActionErrors();
    expect($editor->refresh()->can('publish', $document))->toBeTrue()
        ->and($editor->can('publish', Entry::whereKind('topik')->first()))->toBeFalse()
        ->and($admin->can('publish', $document))->toBeTrue();
    Livewire::test(ManageRoles::class)->callAction(TestAction::make('edit')->table($role), ['permissions' => [$documents->id]])->assertHasNoActionErrors();
    expect($editor->refresh()->can('publish', $document))->toBeFalse();
    Livewire::test(Akun::class)->callAction(TestAction::make('edit')->table($editor), ['role' => 'inactive'])->assertHasNoActionErrors();
    Livewire::test(ManageRoles::class)->callAction(TestAction::make('delete')->table($role));
    expect($role->fresh())->toBeNull();
    $this->actingAs($editor->refresh())->get('/admin')->assertForbidden();
});

it('keeps administrative access reserved and protects roles assigned to deleted users', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $role = Role::create(['name' => 'Penulis']);
    $user = User::factory()->create(['role' => $role->name]);
    $user->delete();
    Livewire::test(ManageRoles::class)
        ->assertActionHidden(TestAction::make('delete')->table($role))
        ->callAction(TestAction::make('edit')->table($role), ['permissions' => [Permission::findByName('access.manage')->id]]);
    expect($role->fresh()->hasPermissionTo('access.manage'))->toBeFalse();
    $user->restore();
    expect($user->refresh()->getRoleNames()->all())->toBe(['Penulis']);
    $this->actingAs($user)->get('/admin/peran')->assertForbidden();
});
