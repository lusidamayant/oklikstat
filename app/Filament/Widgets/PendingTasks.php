<?php

namespace App\Filament\Widgets;

use App\Filament\EntryDestination;
use App\Filament\IndicatorSummary;
use App\Filament\Pages\DataStatistik;
use App\Filament\Pages\IndikatorStatistik;
use App\Models\Entry;
use App\Support\PortalAccess;
use App\Support\PstContent;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

class PendingTasks extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.pending-tasks';

    protected function getViewData(): array
    {
        $entries = Entry::withContent()->whereNull('archived_at')
            ->whereIn('kind', PortalAccess::kinds(auth()->user()))
            ->select(['id', 'kind', 'slug', 'draft', 'published', 'submitted'])
            ->with('latestRevision:revisions.id,revisions.entry_id,revisions.action')
            ->oldest('updated_at')->orderBy('id')->get();

        $groups = [
            'approval' => ['label' => 'Menunggu persetujuan', 'color' => 'danger'],
            'documents' => ['label' => 'Dokumen PST belum diterbitkan', 'color' => 'warning'],
            'returned' => ['label' => 'Dikembalikan untuk revisi', 'color' => 'warning'],
            'drafts' => ['label' => 'Draf belum diterbitkan', 'color' => 'primary'],
        ];
        $years = [];
        foreach ($entries as $entry) {
            $url = EntryDestination::urlFor($entry);
            if (! $url) {
                continue;
            }

            $task = match (true) {
                $entry->submitted => 'approval',
                $entry->latestRevision?->action === 'return' => 'returned',
                $entry->kind === 'pst' && $entry->publishedContent === null => 'documents',
                $entry->publishedContent === null || $entry->draftContent != $entry->publishedContent => 'drafts',
                default => null,
            };
            if (EntryDestination::pageFor($entry) === IndikatorStatistik::class && $entry->publishedContent && DataStatistik::canAccess()) {
                $indicator = IndicatorSummary::fromPublished($entry);
                if ($indicator) {
                    $year = $indicator->latestYear;
                    $years[$year] ??= [];
                    if (! $task) {
                        $years[$year][] = [
                            'title' => $indicator->name,
                            'url' => DataStatistik::getUrl(['edit' => $entry->id]),
                        ];
                    }
                }
            }
            if (! $task || ($task === 'approval' && Gate::denies('publish', $entry))) {
                continue;
            }
            $groups[$task]['items'][] = [
                'title' => $entry->draftContent['title'] ?? PstContent::MENU[$entry->slug] ?? PstContent::CATEGORIES[$entry->slug] ?? $entry->slug,
                'url' => $url,
            ];
        }

        if (count($years) > 1) {
            $oldest = min(array_keys($years));
            $groups['years'] = ['label' => 'Info: indikator dengan data terakhir tahun '.$oldest, 'color' => 'gray', 'items' => $years[$oldest]];
        }

        return ['groups' => array_filter($groups, fn (array $group): bool => ! empty($group['items']))];
    }
}
