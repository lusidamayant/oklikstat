<?php

namespace App\Filament\Resources;

use App\Filament\AccessAudit;
use App\Filament\Resources\Pages\ManageRoles;
use App\Support\PortalAccess;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleResource extends ShieldRoleResource
{
    public static function getPages(): array
    {
        return ['index' => ManageRoles::route('/')];
    }

    public static function form(Schema $schema): Schema
    {
        $permissions = Arr::except(FilamentShield::getCustomPermissions(true), ['access.manage']);

        return $schema->components([
            TextInput::make('name')->label('Nama peran')->required()->maxLength(80)
                ->notIn(array_values(PortalAccess::BUILT_INS))
                ->regex('/^[\pL][\pL\pN _-]*$/u')->unique(ignoreRecord: true)
                ->disabled(fn (?Role $record): bool => $record && $record->users()->withTrashed()->exists())
                ->helperText('Nama peran yang sudah digunakan tidak dapat diubah.'),
            CheckboxList::make('permissions')->label('Hak akses')->columnSpanFull()
                ->helperText('Pengguna dapat menyimpan dan mengajukan draf di modul yang dipilih. Hak publikasi dan penghapusan hanya berlaku di modul tersebut.')
                ->relationship('permissions', 'name', fn (Builder $query) => $query->where('guard_name', 'web')->whereIn('name', array_keys($permissions)))
                ->getOptionLabelFromRecordUsing(fn ($record) => $permissions[$record->name])
                ->saveRelationshipsUsing(function (Role $record, ?array $state) use ($permissions): void {
                    abort_unless(auth()->user()->can('update', $record), 403);
                    $allowed = Permission::whereGuardName('web')->whereIn('name', array_keys($permissions))
                        ->whereKey($state ?? [])->get();
                    $record->syncPermissions($allowed);
                })
                ->columns(2)->bulkToggleable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query) => $query->where('guard_name', 'web'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')->label('Peran')->searchable()->sortable()
                    ->formatStateUsing(fn (string $state) => PortalAccess::label($state)),
                TextColumn::make('type')->label('Jenis')->badge()
                    ->state(fn (Role $record) => isset(PortalAccess::BUILT_INS[$record->name]) ? 'Bawaan' : 'Khusus'),
                TextColumn::make('permissions_count')->label('Hak akses')->counts('permissions'),
                TextColumn::make('users_count')->label('Akun')->counts('users'),
            ])
            ->recordActionsColumnLabel('Aksi')->recordActions([
                ViewAction::make()->label('Lihat')->schema([
                    TextEntry::make('name')->label('Peran')->formatStateUsing(fn (string $state) => PortalAccess::label($state)),
                    TextEntry::make('permissions.name')->label('Hak akses')->listWithLineBreaks()->placeholder('Tidak ada')
                        ->formatStateUsing(fn (string $state) => PortalAccess::PERMISSIONS[$state] ?? $state),
                ]),
                AccessAudit::track(EditAction::make())->label('Ubah'),
                AccessAudit::track(DeleteAction::make())->label('Hapus'),
            ]);
    }
}
