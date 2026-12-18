<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Support\PortalAccess;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Livewire\Attributes\Url;

class LogAudit extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.akun';

    protected static ?string $title = 'Log Audit';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 7;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    #[Url]
    public ?int $event = null;

    public static function canAccess(): bool
    {
        return Akun::canAccess() && auth()->user()->canAccessPanel(Filament::getCurrentOrDefaultPanel());
    }

    public function table(Table $table): Table
    {
        abort_unless(self::canAccess(), 403);

        return $table
            ->query(AuditLog::query()->when($this->event !== null, fn ($query) => $query->whereKey($this->event))
                ->latest('created_at')->latest('id'))
            ->headerActions([
                Action::make('all')->label('Semua aktivitas')->visible($this->event !== null)->url(self::getUrl()),
            ])
            ->columns([
                TextColumn::make('created_at')->label('Waktu (WIB)')->dateTime('d M Y, H:i:s', 'Asia/Jakarta')
                    ->description(fn (AuditLog $record): string => 'Log #'.$record->id),
                TextColumn::make('actor_name')->label('Pengguna')->searchable()->wrap(),
                TextColumn::make('subject_name')->label('Objek')->searchable()->wrap()
                    ->formatStateUsing(fn (AuditLog $record): string => $record->title())
                    ->description(fn (AuditLog $record): string => AuditLog::SUBJECTS[$record->subject_type].' #'.$record->subject_id),
                TextColumn::make('action')->label('Aktivitas')->badge()
                    ->formatStateUsing(fn (string $state): string => AuditLog::ACTIONS[$state])
                    ->color(fn (AuditLog $record): string => $record->actionColor()),
                TextColumn::make('details')->label('Perubahan')->wrap()->listWithLineBreaks()
                    ->state(fn (AuditLog $record): array => self::details($record)),
            ])
            ->filters([
                SelectFilter::make('subject_type')->label('Objek')->options(AuditLog::SUBJECTS),
                SelectFilter::make('action')->label('Aktivitas')->options(AuditLog::ACTIONS),
            ])
            ->emptyStateHeading('Belum ada aktivitas');
    }

    private static function details(AuditLog $record): array
    {
        $rows = [];
        foreach ($record->changes as $field => $change) {
            if ($field === 'email') {
                $rows[] = 'Email diubah';

                continue;
            }
            if ($field === 'deleted') {
                continue;
            }
            if (in_array($field, ['roles', 'permissions'], true)) {
                $before = $change['before'] ?? [];
                $after = $change['after'] ?? [];
                $label = $field === 'roles' ? 'Peran' : 'Hak akses';
                foreach (['ditambahkan' => array_diff($after, $before), 'dicabut' => array_diff($before, $after)] as $action => $items) {
                    if ($items) {
                        $names = array_map(fn ($value) => $field === 'roles' ? PortalAccess::label($value) : (PortalAccess::PERMISSIONS[$value] ?? $value), $items);
                        $rows[] = $label.' '.$action.' - '.implode(', ', $names);
                    }
                }

                continue;
            }
            $label = $field === 'role' ? 'Peran' : 'Nama';
            $value = fn (?string $text) => $text === null ? '-' : ($field === 'role' ? PortalAccess::label($text) : $text);
            $rows[] = $label.' '.$value($change['before'])." \u{2192} ".$value($change['after']);
        }

        return $rows ?: [AuditLog::ACTIONS[$record->action]];
    }
}
