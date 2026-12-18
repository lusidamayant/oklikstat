<?php

namespace App\Filament;

use App\Filament\Pages\Beranda;
use App\Filament\Pages\DokumenPst;
use App\Filament\Pages\IndikatorStatistik;
use App\Filament\Pages\KategoriData;
use App\Filament\Pages\KontenStatistik;
use App\Filament\Pages\Layanan;
use App\Filament\Pages\MenuAsisten;
use App\Filament\Pages\ProfilInstansi;
use App\Models\Entry;
use App\Support\PstContent;
use Illuminate\Support\Facades\Gate;

final class EntryDestination
{
    public static function pageFor(Entry $entry): ?string
    {
        return match ($entry->kind) {
            'topik', 'publikasi', 'rilis' => KontenStatistik::class,
            'layanan' => Layanan::class,
            'pst' => DokumenPst::class,
            'page' => Beranda::class,
            'settings' => ProfilInstansi::class,
            'assistant' => match (true) {
                isset(PstContent::MENU[$entry->slug]) => MenuAsisten::class,
                isset(PstContent::CATEGORIES[$entry->slug]) => KategoriData::class,
                isset(PstContent::CATEGORIES[PstContent::category($entry->slug)]) => IndikatorStatistik::class,
                default => null,
            },
            default => null,
        };
    }

    public static function urlFor(Entry $entry): ?string
    {
        $page = self::pageFor($entry);
        if (! $page || ! $page::canAccess() || Gate::denies('edit', $entry)) {
            return null;
        }

        $parameters = match ($page) {
            Beranda::class => $entry->slug === 'layanan' ? ['tab' => 'services'] : [],
            ProfilInstansi::class => [],
            default => ['edit' => $entry->id],
        };

        return $page::getUrl($parameters);
    }
}
