<?php

namespace App\Filament\Pages;

use App\Filament\ContentStatus;
use App\Filament\Widgets\AssistantOverview;
use App\Filament\Widgets\ContentList;
use App\Filament\Widgets\ContentStats;
use App\Filament\Widgets\PendingTasks;
use App\Filament\Widgets\QuickActions;
use App\Filament\Widgets\RecentActivity;
use App\Filament\Widgets\WebsiteOverview;
use Filament\Pages\Dashboard as BaseDashboard;
use Livewire\Attributes\Url;

class Dashboard extends BaseDashboard
{
    #[Url]
    public string $status = '';

    public function getSubheading(): string
    {
        return 'Selamat datang kembali, '.auth()->user()->name.'!';
    }

    public function getWidgets(): array
    {
        $widgets = [ContentStats::class];

        if ($status = ContentStatus::tryFrom($this->status)) {
            $widgets[] = ContentList::make(['status' => $status]);
        }

        if (Beranda::canAccess() || KontenStatistik::canAccess() || Layanan::canAccess() || DokumenPst::canAccess()) {
            $widgets[] = WebsiteOverview::class;
        }
        if (MenuAsisten::canAccess()) {
            $widgets[] = AssistantOverview::class;
        }

        return $this->status === '' ? [...$widgets, PendingTasks::class, QuickActions::class, RecentActivity::class] : $widgets;
    }
}
