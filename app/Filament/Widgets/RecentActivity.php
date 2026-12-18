<?php

namespace App\Filament\Widgets;

use App\Filament\EntryDestination;
use App\Filament\Pages\LogAudit;
use App\Models\AuditLog;
use App\Models\Entry;
use App\Models\Revision;
use App\Support\PortalAccess;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RecentActivity extends TableWidget
{
    private const LIMIT = 10;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user && $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())
            && (PortalAccess::kinds($user) !== [] || LogAudit::canAccess());
    }

    private function activities(): Collection
    {
        $kinds = PortalAccess::kinds(auth()->user());
        $events = collect();
        if ($kinds) {
            $revisions = Revision::query()
                ->whereHas('entry', fn (Builder $query) => $query->withoutTrashed()
                    ->whereNull('archived_at')->whereIn('kind', $kinds))
                ->with(['entry:id,slug,kind', 'user:id,name'])
                ->latest('created_at')->latest('id')->limit(self::LIMIT)->get();

            foreach ($revisions as $revision) {
                $events->put('revision-'.$revision->id, [
                    'created_at' => $revision->created_at, 'source' => 'revision', 'id' => $revision->id,
                    'title' => $revision->snapshot['title'] ?? $revision->entry->slug,
                    'description' => Entry::KINDS[$revision->entry->kind].' - #'.$revision->id,
                    'action' => $revision->actionLabel(), 'color' => $revision->actionColor(),
                    'actor' => $revision->user?->name ?? 'Sistem',
                    'url' => EntryDestination::urlFor($revision->entry),
                ]);
            }
        }

        if (LogAudit::canAccess()) {
            $logs = AuditLog::query()->latest('created_at')->latest('id')->limit(self::LIMIT)
                ->get(['id', 'actor_name', 'subject_type', 'subject_name', 'action', 'created_at']);
            foreach ($logs as $log) {
                $events->put('audit-'.$log->id, [
                    'created_at' => $log->created_at, 'source' => 'audit', 'id' => $log->id,
                    'title' => $log->title(),
                    'description' => AuditLog::SUBJECTS[$log->subject_type].' - Log #'.$log->id,
                    'action' => AuditLog::ACTIONS[$log->action], 'color' => $log->actionColor(),
                    'actor' => $log->actor_name, 'url' => LogAudit::getUrl(['event' => $log->id]),
                ]);
            }
        }

        // Independent ID sequences only establish order within their own source.
        return $events->sortBy([['created_at', 'desc'], ['source', 'asc'], ['id', 'desc']])->take(self::LIMIT);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Aktivitas Terbaru')
            ->description('10 perubahan terakhir sesuai hak akses Anda.')
            ->records(fn (): Collection => $this->activities())
            ->paginated(false)
            ->recordUrl(fn (array $record): ?string => $record['url'])
            ->columns([
                TextColumn::make('title')->label('Objek')->wrap()
                    ->description(fn (array $record): string => $record['description']),
                TextColumn::make('action')->label('Aktivitas')->badge()
                    ->color(fn (array $record): string => $record['color']),
                TextColumn::make('actor')->label('Pengguna'),
                TextColumn::make('created_at')->label('Waktu (WIB)')->dateTime('d M Y, H:i', 'Asia/Jakarta'),
            ])
            ->emptyStateHeading('Belum ada aktivitas');
    }
}
