<?php

namespace App\Models\Settings;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FooterMenu extends Model
{
    protected $primaryKey = 'entry_state_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['services_heading', 'documents_heading', 'copyright', 'has_service_links', 'has_document_links'];

    protected function casts(): array
    {
        return ['has_service_links' => 'boolean', 'has_document_links' => 'boolean'];
    }

    public function agencyProfile(): BelongsTo
    {
        return $this->belongsTo(AgencyProfile::class, 'entry_state_id', 'entry_state_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(FooterLink::class, 'footer_state_id', 'entry_state_id')->orderBy('group_key')->orderBy('position');
    }

    public function exclusions(): HasMany
    {
        return $this->hasMany(FooterExclusion::class, 'footer_state_id', 'entry_state_id')->orderBy('position');
    }
}
