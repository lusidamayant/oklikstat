<?php

namespace App\Models\Settings;

use App\Models\EntryState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AgencyProfile extends Model
{
    protected $primaryKey = 'entry_state_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['email', 'phone', 'brand_image_path', 'social_title', 'social_text'];

    public function entryState(): BelongsTo
    {
        return $this->belongsTo(EntryState::class, 'entry_state_id', 'id');
    }

    public function footerMenu(): HasOne
    {
        return $this->hasOne(FooterMenu::class, 'entry_state_id', 'entry_state_id');
    }

    public function socialMedia(): HasMany
    {
        return $this->hasMany(SocialMedia::class, 'profile_state_id', 'entry_state_id')->orderBy('position');
    }
}
