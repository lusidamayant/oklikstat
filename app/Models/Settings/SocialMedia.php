<?php

namespace App\Models\Settings;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialMedia extends Model
{
    protected $table = 'social_media';

    public $timestamps = false;

    protected $fillable = ['platform', 'url', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function agencyProfile(): BelongsTo
    {
        return $this->belongsTo(AgencyProfile::class, 'profile_state_id', 'entry_state_id');
    }
}
