<?php

namespace App\Support;

use App\Models\Entry;
use Illuminate\Support\Collection;

class FooterMenu
{
    public const HEADINGS = ['services' => 'Layanan OklikStat', 'pst' => 'Tentang PST'];

    private const SERVICES = ['Website BPS' => 'bps', 'Potik' => 'pojok', 'Desa Cantik' => 'desa', 'Romantik' => 'romantik', 'Statistik Sektoral' => 'sektoral', 'Sepaham' => 'bps'];

    private const DOCUMENTS = ['pst' => 'Pelayanan Statistik Terpadu', 'standar' => 'Standar Pelayanan', 'maklumat' => 'Maklumat Pelayanan', 'kompensasi' => 'Kompensasi Pelayanan'];

    public const COPYRIGHT = '© 2024 BPS Kabupaten Blitar. Semua Hak Dilindungi.';

    public const SOCIAL_TITLE = 'Media Sosial Kami';

    public const SOCIAL_TEXT = 'Ikuti akun resmi BPS Kabupaten Blitar untuk update data & publikasi terkini.';

    public const ICONS = ['Facebook' => 'f09a', 'Instagram' => 'f16d', 'WhatsApp' => 'f232', 'TikTok' => 'e07b'];

    public static function fields(array $contact, Collection $catalog): array
    {
        $footer = $contact['footer'] ?? [];
        $footer['headings'] ??= self::HEADINGS;
        $footer['copyright'] ??= self::COPYRIGHT;
        $footer['services'] ??= collect(self::SERVICES)->map(fn (string $slug, string $label): array => compact('slug', 'label'))->values()->all();
        $footer['pst'] ??= array_map(fn (string $slug): array => ['slug' => $slug, 'label' => ''], array_keys(self::DOCUMENTS));
        $known = array_merge(array_column($footer['pst'], 'slug'), $footer['excluded'] ?? []);
        foreach ($catalog->where('kind', 'pst')->except($known) as $slug => $item) {
            $footer['pst'][] = ['slug' => $slug, 'label' => ''];
        }

        return $footer;
    }

    public static function links(array $rows, Collection $catalog, bool $demo = false): array
    {
        $links = [];
        foreach ($rows as $row) {
            $slug = $row['slug'] ?? '';
            $item = $catalog->get($slug);
            $label = filled($row['label'] ?? null) ? $row['label'] : ($item['title'] ?? self::DOCUMENTS[$slug] ?? null);
            if (! $label || (! $item && $slug && ! isset(self::DOCUMENTS[$slug]))) {
                continue;
            }
            $links[] = ['label' => $label, 'url' => $item ? Entry::destination($item, $demo) : ($row['url'] ?? null)];
        }

        return $links;
    }
}
