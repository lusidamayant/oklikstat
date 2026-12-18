<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\DataStatistik;
use App\Filament\Pages\DokumenPst;
use App\Filament\Pages\IndikatorStatistik;
use App\Filament\Pages\KontenStatistik;
use App\Filament\Pages\Layanan;
use Filament\Widgets\Widget;

class QuickActions extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.quick-actions';

    protected function getViewData(): array
    {
        $links = [];
        foreach ([
            KontenStatistik::class => 'Tambah Konten Statistik',
            Layanan::class => 'Tambah Layanan',
            DokumenPst::class => 'Tambah Dokumen PST',
            IndikatorStatistik::class => 'Tambah Indikator Statistik',
        ] as $page => $label) {
            if ($page::canCreateEntry()) {
                $links[] = ['label' => $label, 'url' => $page::getUrl(['create' => 1]), 'icon' => 'heroicon-o-plus-circle'];
            }
        }
        if (DataStatistik::canAccess()) {
            $links[] = ['label' => 'Perbarui Data Statistik', 'url' => DataStatistik::getUrl(), 'icon' => 'heroicon-o-table-cells'];
        }

        return compact('links');
    }
}
