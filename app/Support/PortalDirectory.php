<?php

namespace App\Support;

use App\Models\Entry;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PortalDirectory
{
    private const PER_PAGE = 9;

    public static function search(Collection $catalog, string $q, string $jenis, int $requestedPage, string $home): LengthAwarePaginator
    {
        $term = mb_strtolower(trim($q));
        $types = Entry::TYPES;

        $items = $catalog->whereIn('kind', array_keys($types))->where('in_search', true)
            ->when(isset($types[$jenis]), fn (Collection $items): Collection => $items->where('kind', $jenis))
            ->filter(fn (array $item): bool => str_contains(mb_strtolower(implode(' ', [$item['title'], $item['aliases'] ?? '', $item['body'] ?? ''])), $term))
            ->sortBy(function (array $item) use ($term): int {
                $aliases = array_map('trim', explode(',', mb_strtolower($item['aliases'] ?? '')));

                return $term !== '' && (mb_strtolower($item['title']) === $term || in_array($term, $aliases, true)) ? 0 : 1;
            })->values();
        $page = min(max(1, $requestedPage), max(1, (int) ceil($items->count() / self::PER_PAGE)));

        return new LengthAwarePaginator($items->forPage($page, self::PER_PAGE), $items->count(), self::PER_PAGE, $page, [
            'path' => $home, 'fragment' => 'hasil', 'query' => array_filter(['q' => $q, 'jenis' => $jenis], fn (string $value): bool => $value !== ''),
        ]);
    }
}
