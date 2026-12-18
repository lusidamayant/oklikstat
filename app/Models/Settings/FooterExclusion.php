<?php

namespace App\Models\Settings;

use App\Models\Entry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FooterExclusion extends Model
{
    public $timestamps = false;

    protected $fillable = ['document_entry_id', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function footerMenu(): BelongsTo
    {
        return $this->belongsTo(FooterMenu::class, 'footer_state_id', 'entry_state_id');
    }

    public function documentEntry(): BelongsTo
    {
        return $this->belongsTo(Entry::class, 'document_entry_id', 'id')->withTrashed();
    }
}
