<?php

namespace App\Models\Assistant;

use App\Models\Entry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataCategory extends Model
{
    protected $primaryKey = 'entry_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['name'];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class)->withTrashed();
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(StatisticalIndicator::class, 'category_entry_id');
    }
}
