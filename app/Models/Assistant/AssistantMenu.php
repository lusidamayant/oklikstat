<?php

namespace App\Models\Assistant;

use App\Models\EntryState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistantMenu extends Model
{
    protected $primaryKey = 'entry_state_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['menu_key'];

    public function entryState(): BelongsTo
    {
        return $this->belongsTo(EntryState::class);
    }
}
