<?php

namespace App\Filament\Pages;

use App\Filament\AccessAudit;
use App\Support\PortalAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class HakAkses extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.akun';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 6;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected ?string $subheading = 'Atur peran khusus untuk setiap hak akses. Hak akses bawaan dan pengelolaan akun hanya dapat dilihat.';

    public static function canAccess(): bool
    {
        return Akun::canAccess();
    }

    private static function customRoles(): Builder
    {
        return Role::whereGuardName('web')->whereNotIn('name', array_keys(PortalAccess::BUILT_INS));
    }

    public function table(Table $table): Table
    {
        return $table->query(Permission::whereGuardName('web')->whereIn('name', array_keys(PortalAccess::PERMISSIONS))->with('roles'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')->label('Hak akses')
                    ->formatStateUsing(fn (string $state) => PortalAccess::PERMISSIONS[$state])
                    ->description(fn (Permission $record) => $record->name)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $keys = collect(PortalAccess::PERMISSIONS)->filter(fn ($label, $key) => str_contains(mb_strtolower($label.' '.$key), mb_strtolower($search)))->keys();

                        return $query->whereIn('name', $keys);
                    })->wrap(),
                TextColumn::make('roles.name')->label('Peran')->badge()->wrap()->placeholder('Tidak ada')
                    ->formatStateUsing(fn (string $state) => PortalAccess::label($state)),
            ])->recordActionsColumnLabel('Aksi')->recordActions([
                AccessAudit::track(Action::make('assign'))->label('Atur peran')->icon('heroicon-o-pencil-square')
                    ->visible(fn (Permission $record) => self::canAccess() && $record->name !== 'access.manage')
                    ->modalHeading(fn (Permission $record) => PortalAccess::PERMISSIONS[$record->name])
                    ->schema([
                        CheckboxList::make('roles')->label('Peran khusus')
                            ->options(fn () => self::customRoles()->orderBy('name')->pluck('name', 'id'))
                            ->helperText('Tambahkan peran khusus di menu Peran. Peran bawaan tidak berubah.'),
                    ])
                    ->fillForm(fn (Permission $record) => ['roles' => $record->roles->whereNotIn('name', array_keys(PortalAccess::BUILT_INS))->modelKeys()])
                    ->modalSubmitActionLabel('Simpan')
                    ->action(function (Permission $record, array $data): void {
                        abort_unless(self::canAccess() && $record->name !== 'access.manage', 403);
                        $custom = self::customRoles()->whereKey($data['roles'])->get();
                        $builtIns = $record->roles()->whereIn('name', array_keys(PortalAccess::BUILT_INS))->get();
                        $record->syncRoles($builtIns->merge($custom));
                    }),
            ]);
    }
}
