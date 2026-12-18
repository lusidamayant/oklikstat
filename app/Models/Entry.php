<?php

namespace App\Models;

use App\Models\Assistant\AssistantChoice;
use App\Models\Assistant\DataCategory;
use App\Models\Settings\FooterExclusion;
use App\Models\Settings\FooterLink;
use App\Support\ModuleContent;
use App\Support\PstContent;
use App\Support\PublishingService;
use App\Support\WebsiteStates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Entry extends Model
{
    use HasFactory, SoftDeletes;

    public const STATISTICS = ['topik', 'publikasi', 'rilis'];

    public const TYPES = ['topik' => 'Topik', 'publikasi' => 'Publikasi', 'rilis' => 'Berita Resmi Statistik', 'layanan' => 'Layanan', 'pst' => 'Dokumen PST'];

    public const KINDS = self::TYPES + ['faq' => 'FAQ', 'assistant' => 'Asisten', 'page' => 'Halaman', 'settings' => 'Pengaturan'];

    protected $fillable = ['slug', 'kind', 'draft'];

    protected static function booted(): void
    {
        static::saved(function (self $entry): void {
            // Versioned writes synchronize every module in PublishingService.
            if (! $entry->isDirty('version') && $entry->isDirty(['draft', 'published', 'kind', 'slug', 'archived_at'])) {
                WebsiteStates::sync($entry);
            }
        });
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class);
    }

    public function latestRevision(): HasOne
    {
        return $this->hasOne(Revision::class)->latestOfMany();
    }

    public function states(): HasMany
    {
        return $this->hasMany(EntryState::class);
    }

    public function dataCategory(): HasOne
    {
        return $this->hasOne(DataCategory::class);
    }

    public function incomingChoices(): HasMany
    {
        return $this->hasMany(AssistantChoice::class, 'target_entry_id');
    }

    public function footerLinks(): HasMany
    {
        return $this->hasMany(FooterLink::class, 'target_entry_id');
    }

    public function footerExclusions(): HasMany
    {
        return $this->hasMany(FooterExclusion::class, 'document_entry_id');
    }

    public function draftState(): HasOne
    {
        return $this->hasOne(EntryState::class)->where('slot', 'draft');
    }

    public function publishedState(): HasOne
    {
        return $this->hasOne(EntryState::class)->where('slot', 'published');
    }

    protected function casts(): array
    {
        return ['default_on_homepage' => 'boolean', 'archived_at' => 'datetime', 'draft' => 'array', 'published' => 'array', 'required' => 'boolean', 'submitted' => 'boolean', 'version' => 'integer'];
    }

    public function scopeWithContent(Builder $query, ?string $module = null, bool $publishedOnly = false): Builder
    {
        return $query->with(ModuleContent::relations($module, $publishedOnly));
    }

    public function scopeSearchDraft(Builder $query, string $search, string $module): Builder
    {
        $pattern = "%{$search}%";

        return $query->where(function (Builder $match) use ($module, $pattern): void {
            if (config("app.module_reads.$module")) {
                $match->whereHas('draftState', function (Builder $state) use ($pattern, $module): void {
                    $state->where('title', 'like', $pattern);
                    if ($module === 'assistant') {
                        $state->orWhere('body', 'like', $pattern);
                    }
                });
            } else {
                $match->where('draft->title', 'like', $pattern);
                if ($module === 'assistant') {
                    $match->orWhere('draft->body', 'like', $pattern);
                }
            }
            if ($module === 'website') {
                $match->orWhere('slug', 'like', $pattern);
            }
        });
    }

    public function getDraftContentAttribute(): ?array
    {
        return ModuleContent::read($this, 'draft');
    }

    public function getPublishedContentAttribute(): ?array
    {
        return ModuleContent::read($this, 'published');
    }

    public static function catalog(): Collection
    {
        // Read the parent rows and eager-loaded children in the same MariaDB snapshot.
        $entries = DB::transaction(fn () => self::query()->withContent(null, true)
            ->whereNull('archived_at')->whereNotNull('published')->orderBy('id')
            ->get(['id', 'slug', 'kind', 'published', 'default_on_homepage']));
        $catalog = $entries->toBase()
            ->mapWithKeys(fn (self $entry): array => [$entry->slug => ['slug' => $entry->slug, 'kind' => $entry->kind] + $entry->publishedContent + ['on_homepage' => $entry->default_on_homepage, 'in_search' => true]])
            ->sortBy(fn (array $item): int => (int) ($item['position'] ?? 100));

        if ($catalog->contains(fn (array $item): bool => isset($item['series']))) {
            PstContent::syncChoices($catalog);
        }

        return $catalog;
    }

    public static function destination(array $item, bool $demo = false): string
    {
        if (! empty($item['file'])) {
            return route('media', [$item['slug'], 'file']);
        }

        return filled($item['url'] ?? null) ? $item['url'] : route($demo ? 'vue.detail' : 'detail', $item['slug']);
    }

    public function change(string $action, int $version, ?array $draft = null, ?int $revision = null): void
    {
        app(PublishingService::class)->apply($this, $action, $version, $draft, $revision);
    }
}
