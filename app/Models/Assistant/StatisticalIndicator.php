<?php

namespace App\Models\Assistant;

use App\Models\EntryState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatisticalIndicator extends Model
{
    protected $primaryKey = 'entry_state_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['category_entry_id', 'name', 'unit', 'source', 'footer'];

    public function entryState(): BelongsTo
    {
        return $this->belongsTo(EntryState::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DataCategory::class, 'category_entry_id', 'entry_id');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(StatisticalData::class, 'indicator_state_id')->orderBy('position');
    }

    public function series(): array
    {
        return $this->only(['name', 'unit', 'source', 'footer']) + [
            'values' => $this->observations->map(fn (StatisticalData $row) => [
                'year' => (string) $row->year,
                'value' => $row->value_text,
            ])->all(),
        ];
    }
}
