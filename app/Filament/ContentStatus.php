<?php

namespace App\Filament;

use App\Models\Entry;
use App\Support\PortalAccess;
use Illuminate\Database\Eloquent\Builder;

enum ContentStatus: string
{
    case Published = 'published';
    case Unpublished = 'unpublished';
    case Submitted = 'submitted';
    case Changed = 'changed';

    public function label(): string
    {
        return match ($this) {
            self::Published => 'Konten Terbit',
            self::Unpublished => 'Belum Terbit',
            self::Submitted => 'Menunggu Persetujuan',
            self::Changed => 'Perubahan Draf',
        };
    }

    public function entries(): Builder
    {
        $query = Entry::query()->whereNull('archived_at')->whereIn('kind', PortalAccess::kinds(auth()->user()));

        return match ($this) {
            self::Published => $query->whereNotNull('published'),
            self::Unpublished => $query->whereNull('published'),
            self::Submitted => $query->where('submitted', true),
            self::Changed => $query->whereNotNull('published')->whereColumn('draft', '!=', 'published'),
        };
    }
}
