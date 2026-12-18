<?php

use App\Filament\Pages\Akun;
use App\Filament\Pages\HakAkses;
use App\Filament\Pages\LogAudit;
use App\Filament\Resources\Pages\ManageRoles;
use App\Filament\Widgets\RecentActivity;
use App\Models\AuditLog;
use App\Models\Entry;
use App\Models\Revision;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('audits account lifecycle and role changes without credentials or email addresses', function () {
    $data = ['name' => 'Audit Account', 'email' => 'private@example.org', 'role' => 'editor'];
    $password = fake()->password(18, 20);
    Livewire::test(Akun::class)->callAction('create', $data + ['password' => $password])->assertHasNoActionErrors();
    $account = User::whereEmail($data['email'])->sole();
    $updated = ['name' => 'New Name', 'role' => 'inactive', 'email' => 'updated@example.org'];
    foreach ([$data, $updated] as $values) {
        Livewire::test(Akun::class)->callAction(TestAction::make('edit')->table($account), $values)->assertHasNoActionErrors();
    }
    Livewire::test(Akun::class)->callAction(TestAction::make('delete')->table($account))->assertHasNoActionErrors();
    Livewire::test(Akun::class)->filterTable('trashed', true)
        ->callAction(TestAction::make('restore')->table($account))->assertHasNoActionErrors();
    $logs = AuditLog::orderBy('id')->get();
    expect($logs->pluck('action')->all())->toBe(['create', 'update', 'delete', 'restore'])
        ->and($logs->pluck('subject_type')->unique()->all())->toBe(['account'])
        ->and($logs->pluck('subject_id')->unique()->all())->toBe([$account->id])
        ->and($logs->pluck('actor_id')->unique()->all())->toBe([auth()->id()])
        ->and($logs[1]->changes['role'])->toBe(['before' => 'editor', 'after' => 'inactive'])
        ->and($logs[1]->changes['email'])->toBe(['changed' => true])
        ->and($logs->map->getAttributes()->toJson())->not->toContain($password, $account->password, '@example.org', 'remember_token')
        ->and(Revision::count())->toBe(0);
    expect(fn () => $logs[0]->delete())->toThrow(LogicException::class);
    expect(fn () => $logs[0]->forceFill(['action' => 'update'])->save())->toThrow(LogicException::class);
});

it('audits role names and both permission assignment paths once per real change', function () {
    $grant = Permission::findByName('website.documents');
    $publish = Permission::findByName('content.publish');
    Livewire::test(ManageRoles::class)->callAction('create', ['name' => 'Reviewers', 'permissions' => [$grant->id]])->assertHasNoActionErrors();
    $role = Role::findByName('Reviewers');
    foreach ([[$role->id], [$role->id], []] as $roles) {
        Livewire::test(HakAkses::class)->callAction(TestAction::make('assign')->table($publish), ['roles' => $roles])->assertHasNoActionErrors();
    }
    Livewire::test(ManageRoles::class)->callAction(TestAction::make('edit')->table($role), [
        'name' => 'New Reviewers', 'permissions' => [$publish->id],
    ])->assertHasNoActionErrors();
    Livewire::test(ManageRoles::class)->callAction(TestAction::make('delete')->table($role))->assertHasNoActionErrors();
    $logs = AuditLog::orderBy('id')->get();
    expect($logs->pluck('subject_type')->all())->toBe(['role', 'permission', 'permission', 'role', 'role'])
        ->and($logs->pluck('action')->all())->toBe(['create', 'assign', 'assign', 'update', 'delete'])
        ->and($logs[0]->changes['permissions']['after'])->toBe(['website.documents'])
        ->and($logs[1]->changes['roles']['after'])->toContain('Reviewers')
        ->and($logs[2]->changes['roles']['after'])->not->toContain('Reviewers')
        ->and($logs[3]->changes['permissions'])->toBe(['before' => ['website.documents'], 'after' => ['content.publish']])
        ->and($logs[3]->changes['name']['before'])->toBe('Reviewers')
        ->and($logs[4]->subject_name)->toBe('New Reviewers');
    $this->get('/admin/log-audit')->assertOk()->assertSee('Reviewers')->assertSee('New Reviewers');
    Livewire::test(LogAudit::class)->filterTable('subject_type', 'role')->assertCountTableRecords(3);
});

it('merges only permitted events, including for access-only users', function () {
    $this->freezeTime();
    $entry = Entry::factory()->create();
    $entry->change('draft', 0, ['title' => 'Visible statistics']);
    $editor = User::factory()->create(['role' => 'editor']);
    foreach (range(1, 10) as $number) {
        Livewire::test(ManageRoles::class)->callAction('create', ['name' => "Restricted role $number", 'permissions' => []])->assertHasNoActionErrors();
    }
    Livewire::test(RecentActivity::class)->assertSee('Restricted role 10')->assertDontSee('Visible statistics');
    $this->actingAs($editor);
    $this->get('/admin/log-audit')->assertForbidden();
    $this->get('/admin')->assertDontSee('Restricted role')->assertDontSee('Log Audit');
    Livewire::test(RecentActivity::class)->assertSee('Visible statistics')->assertDontSee('Restricted role');
    $manager = Role::create(['name' => 'Accounts']);
    $manager->givePermissionTo('access.manage');
    $this->actingAs(User::factory()->create(['role' => $manager->name]));
    Livewire::test(RecentActivity::class)->assertSee('Restricted role 10')->assertDontSee('Visible statistics');
    $this->get('/admin/log-audit')->assertOk();
    expect(AuditLog::count())->toBe(10)->and(Revision::count())->toBe(1);
});

it('orders mixed histories across matching IDs and links to the selected audit event', function () {
    $this->freezeTime();
    $entry = Entry::factory()->create();
    $entry->change('draft', 0, ['title' => 'Original statistics']);
    $this->travel(1)->second();
    Livewire::test(ManageRoles::class)->callAction('create', ['name' => 'First role', 'permissions' => []]);
    $first = AuditLog::sole();
    $this->travel(1)->second();
    Livewire::test(ManageRoles::class)->callAction('create', ['name' => 'Second role', 'permissions' => []]);
    $this->travel(1)->second();
    $entry->change('draft', 1, ['title' => 'Latest statistics']);
    $url = LogAudit::getUrl(['event' => $first->id]);
    Livewire::test(RecentActivity::class)->assertSee($url)
        ->assertSeeInOrder(['Latest statistics', 'Second role', 'First role', 'Original statistics']);
    $this->get($url)->assertOk()->assertSee('First role')->assertDontSee('Second role')->assertSee('Semua aktivitas');
    $this->actingAs(User::factory()->create(['role' => 'editor']));
    $this->get($url)->assertForbidden();
    Livewire::test(LogAudit::class)->assertForbidden();
});

it('rolls back a change when audit persistence fails and ignores invalid input', function () {
    Livewire::test(Akun::class)->callAction('create', [])->assertHasActionErrors();
    AuditLog::creating(fn () => false);
    expect(fn () => Livewire::test(ManageRoles::class)->callAction('create', [
        'name' => 'Failed role', 'permissions' => [Permission::findByName('website.documents')->id],
    ]))->toThrow(RuntimeException::class, 'Could not record the audit log.');
    expect(Role::whereName('Failed role')->exists())->toBeFalse()->and(AuditLog::count())->toBe(0);
});
