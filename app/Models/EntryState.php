<?php

namespace App\Models;

use App\Models\Assistant\AssistantChoice;
use App\Models\Assistant\AssistantMenu;
use App\Models\Assistant\StatisticalIndicator;
use App\Models\Settings\AgencyProfile;
use App\Models\Website\HomepageSection;
use App\Models\Website\Service;
use App\Models\Website\ServiceDocument;
use App\Models\Website\StatisticalContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EntryState extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'slot', 'title', 'body', 'aliases', 'sort_order', 'publication_date',
        'meta_title', 'meta_description', 'image_path', 'image_alt_text',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'publication_date' => 'immutable_date:Y-m-d'];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class)->withTrashed();
    }

    public function homepageSection(): HasOne
    {
        return $this->hasOne(HomepageSection::class);
    }

    public function assistantMenu(): HasOne
    {
        return $this->hasOne(AssistantMenu::class);
    }

    public function agencyProfile(): HasOne
    {
        return $this->hasOne(AgencyProfile::class);
    }

    public function assistantChoices(): HasMany
    {
        return $this->hasMany(AssistantChoice::class, 'source_state_id')->orderBy('position');
    }

    public function statisticalIndicator(): HasOne
    {
        return $this->hasOne(StatisticalIndicator::class);
    }

    public function statisticalContent(): HasOne
    {
        return $this->hasOne(StatisticalContent::class);
    }

    public function service(): HasOne
    {
        return $this->hasOne(Service::class);
    }

    public function serviceDocument(): HasOne
    {
        return $this->hasOne(ServiceDocument::class);
    }
}
