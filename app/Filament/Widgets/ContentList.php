<?php

namespace App\Filament\Widgets;

use App\Filament\ContentStatus;
use App\Filament\Pages\Dashboard;
use App\Models\Entry;
use App\Support\PstContent;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ContentList extends TableWidget
{
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public ContentStatus $status;

    public function table(Table $table): Table
    {
        return $table
            ->heading($this->status->label())
            ->query($this->status->entries()->withContent())
            ->defaultSort('updated_at', 'desc')
            ->headerActions([
                Action::make('close')->label('Tutup')->color('gray')->url(Dashboard::getUrl()),
            ])
            ->columns([
                TextColumn::make('title')->label('Konten')->wrap()
                    ->state(function (Entry $record): string {
                        $content = $this->status === ContentStatus::Published ? $record->publishedContent : $record->draftContent;

                        return $content['title'] ?? PstContent::MENU[$record->slug] ?? PstContent::CATEGORIES[$record->slug] ?? $record->slug;
                    }),
                TextColumn::make('kind')->label('Jenis')->badge()
                    ->formatStateUsing(fn (string $state): string => Entry::KINDS[$state] ?? $state),
                TextColumn::make('updated_at')->label('Diperbarui (WIB)')->dateTime('d M Y, H:i', 'Asia/Jakarta')->sortable(),
            ])
            ->emptyStateHeading('Tidak ada konten dengan status ini');
    }
}
