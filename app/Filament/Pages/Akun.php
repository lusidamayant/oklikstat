<?php

namespace App\Filament\Pages;

use App\Filament\AccessAudit;
use App\Models\User;
use App\Support\PortalAccess;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Arr;

class Akun extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.akun';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 4;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('access.manage') ?? false;
    }

    protected function accountFields(): array
    {
        return [
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            TextInput::make('email')->label('Email')->email()->required()->maxLength(255)->unique(User::class, 'email', ignoreRecord: true),
            Select::make('role')->label('Peran')->options(fn () => PortalAccess::roleOptions())
                ->default('editor')->required()
                ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            AccessAudit::track(CreateAction::make())->label('Tambah akun')->model(User::class)->modelLabel('akun')
                ->schema([...$this->accountFields(), TextInput::make('password')->label('Kata sandi')->password()->required()->minLength(12)])
                ->using(function (array $data): User {
                    abort_unless(self::canAccess(), 403);
                    abort_unless(isset(PortalAccess::roleOptions()[$data['role']]), 403);
                    $role = Arr::pull($data, 'role');
                    $user = new User($data);
                    $user->role = $role;
                    $user->save();

                    return $user;
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->query(User::query())->recordTitleAttribute('name')->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable()->sortable(),
                TextColumn::make('role')->label('Peran')->badge()->formatStateUsing(fn (string $state) => PortalAccess::label($state)),
            ])
            ->filters([SelectFilter::make('role')->label('Peran')->options(fn () => PortalAccess::roleOptions()), TrashedFilter::make()->label('Sampah')])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([
                ViewAction::make()->label('Lihat')->schema([
                    TextEntry::make('name')->label('Nama'),
                    TextEntry::make('email')->label('Email'),
                    TextEntry::make('role')->label('Peran'),
                ]),
                AccessAudit::track(EditAction::make())->label('Ubah')->visible(fn (User $record): bool => ! $record->trashed())
                    ->schema($this->accountFields())->using(function (User $record, array $data): User {
                        abort_unless(self::canAccess(), 403);
                        if (! $record->is(auth()->user())) {
                            abort_unless(isset(PortalAccess::roleOptions()[$data['role']]), 403);
                            $record->role = $data['role'];
                        }
                        $record->fill(['name' => $data['name'], 'email' => $data['email']])->save();

                        return $record;
                    }),
                AccessAudit::track(DeleteAction::make())->label('Hapus')->visible(fn (User $record): bool => self::canAccess() && ! $record->trashed() && ! $record->is(auth()->user())),
                AccessAudit::track(RestoreAction::make())->label('Pulihkan')->visible(fn (User $record): bool => self::canAccess() && $record->trashed()),
            ]);
    }
}
