<?php

namespace App\Filament;

use App\Models\Entry;
use App\Support\ModuleContent;
use App\Support\PstContent;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use UnitEnum;

abstract class AssistantTable extends EntryEditor implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Asisten PST';

    protected string $view = 'filament.pages.pst';

    protected const MODE = 'menu';

    protected const ENTRY_KIND = 'assistant';

    protected function entries(): Builder
    {
        $query = Entry::withContent('assistant')->where('kind', 'assistant');
        if (config('app.module_reads.assistant')) {
            return match (static::MODE) {
                'menu' => $query->whereHas('draftState.assistantMenu'),
                'category' => $query->with('dataCategory')->whereHas('dataCategory'),
                default => $query->with('states.statisticalIndicator.category')->whereHas('draftState.statisticalIndicator'),
            };
        }

        return match (static::MODE) {
            'menu' => $query->whereIn('slug', array_keys(PstContent::MENU)),
            'category' => $query->whereIn('slug', array_keys(PstContent::CATEGORIES)),
            default => $query->where(function (Builder $query): void {
                foreach (array_keys(PstContent::CATEGORIES) as $key) {
                    $query->orWhere('slug', 'like', $key.'-%');
                }
            }),
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')->label('Tambah indikator')->icon('heroicon-m-plus')
                ->visible(fn (): bool => static::MODE === 'indicator' && ! $this->editing)
                ->action(fn () => $this->open()),
            Action::make('back')->label('Kembali ke daftar')->color('gray')->icon('heroicon-m-arrow-left')
                ->visible(fn (): bool => $this->editing)->action(function (): void {
                    $this->reset('entryId', 'version', 'editing', 'fields');
                    $this->resetValidation();
                }),
        ];
    }

    protected function label(Entry $record): string
    {
        if (static::MODE === 'category' && config('app.module_reads.assistant')) {
            return $record->dataCategory->name;
        }

        return PstContent::MENU[$record->slug] ?? PstContent::CATEGORIES[$record->slug] ?? Str::after($record->draftContent['title'], '📊 ');
    }

    protected function message(Entry $record): string
    {
        if (static::MODE !== 'category') {
            return $record->draftContent['body'];
        }
        $catalog = once(fn () => Entry::catalog());
        $choices = $catalog[$record->slug]['choices'] ?? $record->draftContent['choices'];

        return PstContent::categoryBody($record->draftContent['body'], $choices, $catalog);
    }

    public function table(Table $table): Table
    {
        $series = in_array(static::MODE, ['indicator', 'values'], true);
        $filters = [SelectFilter::make('submitted')->label('Tinjauan')->options([1 => 'Menunggu tinjauan', 0 => 'Tidak diajukan'])];
        if ($series) {
            $filters[] = SelectFilter::make('category')->label('Kategori')->options(PstContent::CATEGORIES)
                ->query(function (Builder $query, array $data): Builder {
                    $key = $data['value'] ?? '';
                    if (isset(PstContent::CATEGORIES[$key]) && config('app.module_reads.assistant')) {
                        return $query->whereHas('draftState.statisticalIndicator.category.entry', fn (Builder $category) => $category->where('slug', $key));
                    }

                    return isset(PstContent::CATEGORIES[$key]) ? $query->where('slug', 'like', $key.'-%') : $query;
                });
        }
        if (static::MODE === 'indicator' && auth()->user()->can('content.trash')) {
            $filters[] = TrashedFilter::make()->label('Sampah');
        }

        return $table->query(fn (): Builder => $this->entries())
            ->recordTitle(fn (Entry $record): string => $this->label($record))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('title')->label($series ? 'Indikator' : (static::MODE === 'category' ? 'Kategori' : 'Menu'))
                    ->state(fn (Entry $record): string => $this->label($record))->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->searchDraft($search, 'assistant')),
                TextColumn::make('category')->label('Kategori')->visible($series)
                    ->state(fn (Entry $record): string => config('app.module_reads.assistant')
                        ? $record->states->firstWhere('slot', 'draft')->statisticalIndicator->category->name
                        : PstContent::CATEGORIES[PstContent::category($record->slug)]),
                TextColumn::make('unit')->label('Satuan')->visible($series)
                    ->state(fn (Entry $record): string => ModuleContent::series($record, 'draft')['unit']),
                TextColumn::make('years')->label('Tahun')->visible(static::MODE === 'indicator')
                    ->state(fn (Entry $record): string => implode(', ', array_column(ModuleContent::series($record, 'draft')['values'], 'year')))->wrap(),
                TextColumn::make('values')->label('Tahun dan nilai')->visible(static::MODE === 'values')
                    ->state(fn (Entry $record): array => array_map(fn (array $row): string => $row['year'].' · '.$row['value'], ModuleContent::series($record, 'draft')['values']))->listWithLineBreaks(),
                TextColumn::make('message')->state(fn (Entry $record): string => $this->message($record))->label('Pesan')->visible(! $series)->limit(75)->wrap(),
                TextColumn::make('status')->label('Status')->badge()
                    ->state(fn (Entry $record): string => $record->submitted ? 'Menunggu tinjauan' : ($record->draftContent == $record->publishedContent ? 'Terbit' : 'Draf'))
                    ->color(fn (string $state): string => match ($state) {
                        'Terbit' => 'success','Draf' => 'gray',default => 'warning'
                    }),
            ])->filters($filters)->recordActionsColumnLabel('Aksi')
            ->recordActions([
                ViewAction::make()->label('Lihat')->schema([TextEntry::make('message')->state(fn (Entry $record): string => $this->message($record))->label('Pesan tersimpan')->extraAttributes(['style' => 'white-space:pre-line'])]),
                Action::make('edit')->label('Ubah')->icon('heroicon-m-pencil-square')
                    ->visible(fn (Entry $record): bool => ! $record->trashed())
                    ->action(fn (Entry $record) => $this->open($record->id)),
                DeleteAction::make()->label('Hapus')->visible(static::MODE === 'indicator')->authorize('delete'),
                RestoreAction::make()->label('Pulihkan')->visible(static::MODE === 'indicator')->authorize('restore'),
            ]);
    }

    public function open(?int $id = null): void
    {
        parent::open($id);
        if (! $id) {
            $this->fields = ['category' => '', 'values' => [['year' => '', 'value' => '']]];
        }
    }

    abstract protected function draft(Entry $entry): array;

    public function save(): void
    {
        abort_unless($this->entryId || static::MODE === 'indicator', 403);
        $entry = $this->entryId ? $this->entries()->findOrFail($this->entryId) : new Entry(['kind' => 'assistant']);
        Gate::authorize('edit', $entry);
        $draft = $this->draft($entry);
        DB::transaction(function () use ($entry, $draft): void {
            if (! $entry->exists) {
                $entry->slug = $this->fields['category'].'-'.Str::lower(Str::random(10));
                $entry->draft = $draft;
                $entry->save();
            }
            $entry->change('draft', $this->version, $draft);
        });
        $this->open($entry->id);
        session()->flash('notice', 'Draf tersimpan.');
    }

    protected function getViewData(): array
    {
        $data = parent::getViewData();

        return $data + ['mode' => static::MODE, 'categories' => PstContent::CATEGORIES, 'reply' => $data['selected'] ? $this->message($data['selected']) : null];
    }
}
