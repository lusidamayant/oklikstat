<?php

namespace App\Models\Website;

use App\Models\EntryState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

abstract class WebsiteRecord extends Model
{
    protected $primaryKey = 'entry_state_id';

    public $incrementing = false;

    public $timestamps = false;

    public function entryState(): BelongsTo
    {
        return $this->belongsTo(EntryState::class);
    }
}
