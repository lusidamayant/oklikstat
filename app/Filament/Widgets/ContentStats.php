<?php

namespace App\Filament\Widgets;

use App\Filament\ContentStatus;
use App\Filament\Pages\Dashboard;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ContentStats extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['md' => 2, 'xl' => 4];

    protected function getStats(): array
    {
        return [
            $this->card(ContentStatus::Published, 'Tersedia di situs', 'check-circle', 'success'),
            $this->card(ContentStatus::Unpublished, 'Tanpa versi terbit', 'document-text', 'gray'),
            $this->card(ContentStatus::Submitted, 'Diajukan untuk ditinjau', 'clock', 'warning'),
            $this->card(ContentStatus::Changed, 'Berbeda dari versi terbit', 'pencil-square', 'primary'),
        ];
    }

    private function card(ContentStatus $status, string $description, string $icon, string $color): Stat
    {
        return Stat::make($status->label(), $status->entries()->count())
            ->icon('heroicon-o-'.$icon)
            ->description($description)
            ->descriptionIcon('heroicon-m-arrow-right')
            ->color($color)
            ->url(Dashboard::getUrl(['status' => $status->value]));
    }
}
