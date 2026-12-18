<?php

namespace App\Filament;

use App\Models\Entry;
use App\Models\EntryState;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

abstract class WebsiteTable extends EntryEditor implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected string $view = 'filament.pages.website';

    public bool $sorting = false;

    protected function entries(): Builder
    {
        return Entry::withContent('website')->whereIn('kind', static::CREATE_KINDS)->whereNull('archived_at');
    }

    protected function canReorder(): bool
    {
        return true;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')->label('Tambah '.lcfirst(static::$title))->icon('heroicon-m-plus')
                ->visible(fn (): bool => ! $this->editing && ! $this->sorting)->action(fn () => $this->open()),
            Action::make('sort')->label('Atur urutan')->color('gray')->icon('heroicon-m-arrows-up-down')
                ->visible(fn (): bool => ! $this->editing && ! $this->sorting)
                ->action(function (): void {
                    $this->sorting = true;
                }),
            Action::make('back')->label('Kembali ke daftar')->color('gray')->icon('heroicon-m-arrow-left')
                ->visible(fn (): bool => $this->editing || $this->sorting)
                ->action(function (): void {
                    $this->reset('editing', 'sorting', 'entryId', 'fields', 'version', 'image', 'file');
                    $this->resetValidation();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->query(fn (): Builder => $this->entries())
            ->recordTitle(fn (Entry $record): string => $record->draftContent['title'])
            ->defaultSort(function (Builder $query): Builder {
                if (config('app.module_reads.website')) {
                    $position = EntryState::selectRaw('COALESCE(sort_order, 100)')->whereColumn('entry_id', 'entries.id')->where('slot', 'draft');

                    return $query->orderBy($position)->orderBy('id');
                }
                $position = $query->getQuery()->getGrammar()->wrap('draft->position');

                return $query->orderByRaw("COALESCE($position, 100) + 0")->orderBy('id');
            })
            ->columns([
                ImageColumn::make('image')->label('Gambar')->imageSize(40)
                    ->hidden(static::CREATE_KINDS === ['pst'])
                    ->state(function (Entry $record): ?string {
                        if ($record->trashed()) {
                            return null;
                        }
                        if (isset($record->draftContent['image'])) {
                            return route('media', [$record->slug, 'image', 'draft']);
                        }
                        $icon = $record->slug === 'sektoral' ? 'bps' : $record->slug;

                        return is_file(public_path($icon.'.png')) ? asset($icon.'.png') : null;
                    }),
                TextColumn::make('draftContent.title')->label('Judul')->wrap()
                    ->description(fn (Entry $record): string => $record->trashed() ? 'Di sampah' : $record->slug)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->searchDraft($search, 'website')),
                TextColumn::make('kind')->label('Jenis')->visible(count(static::CREATE_KINDS) > 1)
                    ->formatStateUsing(fn (string $state): string => Entry::TYPES[$state]),
                TextColumn::make('visibility')->label('Tampil di draf')
                    ->visible(static::CREATE_KINDS === Entry::STATISTICS)
                    ->state(fn (Entry $record): string => implode(' · ', array_filter([
                        ($record->draftContent['on_homepage'] ?? $record->default_on_homepage) ? 'Beranda' : null,
                        ($record->draftContent['in_search'] ?? true) ? 'Pencarian' : null,
                    ])) ?: 'Tersembunyi'),
                TextColumn::make('draftContent.position')->label('Urutan')->placeholder('—'),
                TextColumn::make('status')->label('Status')->badge()
                    ->state(fn (Entry $record): string => $record->submitted ? 'Menunggu tinjauan' : ($record->draftContent == $record->publishedContent ? 'Terbit' : 'Draf'))
                    ->color(fn (string $state): string => match ($state) {
                        'Terbit' => 'success','Draf' => 'gray',default => 'warning'
                    }),
                TextColumn::make('updated_at')->label('Diperbarui')->dateTime('d M Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kind')->label('Jenis')->options(array_intersect_key(Entry::TYPES, array_flip(static::CREATE_KINDS)))
                    ->visible(count(static::CREATE_KINDS) > 1),
                SelectFilter::make('publication')->label('Publikasi')->options(['published' => 'Sudah terbit', 'draft' => 'Belum terbit', 'review' => 'Menunggu tinjauan'])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'published' => $query->whereNotNull('published'),
                        'draft' => $query->whereNull('published'),
                        'review' => $query->where('submitted', true),
                        default => $query,
                    }),
                TrashedFilter::make()->label('Sampah')->visible(fn (): bool => auth()->user()->can('content.trash')),
            ])
            ->recordActionsColumnLabel('Aksi')
            ->recordActions([
                ViewAction::make()->label('Lihat')->schema([
                    TextEntry::make('draftContent.title')->label('Judul'),
                    TextEntry::make('draftContent.body')->label('Deskripsi')->placeholder('—'),
                    TextEntry::make('draftContent.url')->label('Tautan')->placeholder('—'),
                    TextEntry::make('draftContent.date')->label('Tanggal')->placeholder('—'),
                    TextEntry::make('preview')->label('Draf')->state('Buka pratinjau')
                        ->visible(fn (Entry $record): bool => ! $record->trashed())
                        ->url(fn (Entry $record): string => route('preview', $record))->openUrlInNewTab(),
                ]),
                Action::make('edit')->label('Ubah')->icon('heroicon-m-pencil-square')
                    ->visible(fn (Entry $record): bool => ! $record->trashed())
                    ->action(fn (Entry $record) => $this->open($record->id)),
                DeleteAction::make()->label('Hapus')->authorize('delete')->modalDescription('Konten akan dipindahkan ke sampah dan tidak lagi tampil di situs.'),
                RestoreAction::make()->label('Pulihkan')->authorize('restore'),
            ]);
    }

    protected function getViewData(): array
    {
        return parent::getViewData() + [
            'entries' => $this->sorting ? $this->entries()->orderBy('id')->get()
                ->sortBy(fn (Entry $entry): int => (int) ($entry->draftContent['position'] ?? 100)) : [],
        ];
    }
}
