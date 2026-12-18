<?php

namespace App\Support;

use App\Models\Entry;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class PortalContent
{
    public static function page(Collection $catalog, array $page, string $section): array
    {
        $content = Arr::only($page, ['title', 'body', 'alt', 'section_label', 'search_title', 'search_placeholder']);
        $content['image'] = isset($page['image']) ? route('media', [$page['slug'], 'image']) : null;

        if ($section === 'detail') {
            $content['choices'] = collect($page['choices'] ?? [])
                ->map(fn (string $slug): string => $catalog[$slug]['title'] ?? 'Tujuan belum tersedia')->values();

            return $content;
        }

        $content['image'] ??= asset('bps-hero.png');

        return $content;
    }

    /** @return array{statistics: Collection, services: Collection, serviceTitle: string} */
    public static function cards(Collection $catalog, bool $demo): array
    {
        $card = fn (array $item): array => self::card($item, $demo);

        return [
            'statistics' => $catalog->whereIn('kind', Entry::STATISTICS)->where('on_homepage', true)->map($card)->values(),
            'services' => $catalog->where('kind', 'layanan')->map($card)->values(),
            'serviceTitle' => $catalog['layanan']['title'] ?? 'Info Apa Yang Anda Cari',
        ];
    }

    private static function card(array $item, bool $demo): array
    {
        return Arr::only($item, ['slug', 'title', 'body', 'date', 'alt']) + [
            'href' => Entry::destination($item, $demo),
            'pdf' => isset($item['file']),
            'image' => self::cardImage($item),
        ];
    }

    private static function cardImage(array $item): ?string
    {
        if (isset($item['image'])) {
            return route('media', [$item['slug'], 'image']);
        }

        $icon = $item['slug'] === 'sektoral' ? 'bps' : $item['slug'];
        $provided = ['katalog', 'brs', 'inflasi', 'pariwisata', 'pendidikan', 'tenaga-kerja', 'transportasi', 'konsumsi', 'bps', 'desa', 'pojok', 'romantik', 'halo'];

        return in_array($icon, $provided, true) ? asset($icon.'.png') : null;
    }
}
