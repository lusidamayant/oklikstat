<?php

namespace App\Models\Assistant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatisticalData extends Model
{
    protected $table = 'statistical_data';

    public $timestamps = false;

    protected $fillable = ['year', 'position', 'value_text'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'position' => 'integer'];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(StatisticalIndicator::class, 'indicator_state_id', 'entry_state_id');
    }
}
