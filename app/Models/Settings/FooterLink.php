<?php

namespace App\Models\Settings;

use App\Models\Entry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FooterLink extends Model
{
    public $timestamps = false;

    protected $fillable = ['group_key', 'position', 'label', 'target_entry_id', 'url'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function footerMenu(): BelongsTo
    {
        return $this->belongsTo(FooterMenu::class, 'footer_state_id', 'entry_state_id');
    }

    public function targetEntry(): BelongsTo
    {
        return $this->belongsTo(Entry::class, 'target_entry_id', 'id')->withTrashed();
    }
}
