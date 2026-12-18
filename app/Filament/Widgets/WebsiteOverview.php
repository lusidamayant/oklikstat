<?php

namespace App\Filament\Widgets;

use App\Models\Entry;
use App\Support\PortalAccess;
use Filament\Widgets\Widget;

class WebsiteOverview extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.website-overview';

    protected function getViewData(): array
    {
        $kinds = PortalAccess::kinds(auth()->user());
        $entries = Entry::withContent('website', true)->whereNull('archived_at')->whereIn('kind', $kinds)
            ->whereIn('kind', [...Entry::STATISTICS, 'layanan', 'pst', 'page'])
            ->get(['id', 'kind', 'slug', 'published', 'default_on_homepage']);
        $statistics = $entries->whereIn('kind', Entry::STATISTICS);
        $documents = $entries->where('kind', 'pst');
        $home = $searchOnly = $unlisted = 0;

        foreach ($statistics->whereNotNull('published') as $entry) {
            if ($entry->publishedContent['on_homepage'] ?? $entry->default_on_homepage) {
                $home++;
            } elseif ($entry->publishedContent['in_search'] ?? true) {
                $searchOnly++;
            } else {
                $unlisted++;
            }
        }

        $statistics = $statistics->count();
        $services = $entries->where('kind', 'layanan')->count();

        return [
            'metrics' => array_filter([
                'Konten Statistik' => in_array('topik', $kinds, true) ? $statistics : null,
                'Layanan' => in_array('layanan', $kinds, true) ? $services : null,
                'Dokumen PST' => in_array('pst', $kinds, true) ? $documents->count() : null,
            ], fn ($count) => $count !== null),
            'statistics' => $statistics,
            'services' => $services,
            'documents' => $documents->count(),
            'publishedDocuments' => $documents->whereNotNull('published')->count(),
            'homePublished' => $entries->firstWhere('slug', 'beranda')?->publishedContent !== null,
            'visibility' => [$home, $searchOnly, $unlisted],
        ];
    }
}
