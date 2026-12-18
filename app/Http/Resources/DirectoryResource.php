<?php

namespace App\Http\Resources;

use App\Models\Entry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** @mixin LengthAwarePaginator */
class DirectoryResource extends JsonResource
{
    /** @return array{page: int, pages: int, total: int, items: Collection} */
    public function toArray(Request $request): array
    {
        return [
            'page' => $this->currentPage(),
            'pages' => $this->lastPage(),
            'total' => $this->total(),
            'items' => $this->getCollection()->values()->map(fn (array $item): array => [
                'slug' => $item['slug'],
                'title' => $item['title'],
                'kind' => $item['kind'],
                'href' => Entry::destination($item, $request->routeIs('vue.*')),
                'summary' => Str::limit($item['body'] ?? $item['date'] ?? 'BPS Kabupaten Blitar', 75),
            ]),
        ];
    }
}
