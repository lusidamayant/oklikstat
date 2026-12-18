<?php

namespace App\Models\Assistant;

use App\Models\Entry;
use App\Models\EntryState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistantChoice extends Model
{
    public $timestamps = false;

    protected $fillable = ['position', 'target_entry_id'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function sourceState(): BelongsTo
    {
        return $this->belongsTo(EntryState::class, 'source_state_id');
    }

    public function targetEntry(): BelongsTo
    {
        return $this->belongsTo(Entry::class, 'target_entry_id')->withTrashed();
    }
}
