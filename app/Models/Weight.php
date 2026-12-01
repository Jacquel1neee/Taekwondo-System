<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['athlete_entry_id', 'registered_weight', 'official_weight', 'weighed_by', 'category_approved', 'note', 'weighed_at'])]
class Weight extends Model
{
    protected function casts(): array
    {
        return [
            'registered_weight' => 'decimal:1',
            'official_weight' => 'decimal:1',
            'category_approved' => 'boolean',
            'weighed_at' => 'datetime',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(AthleteEntry::class, 'athlete_entry_id');
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'weighed_by');
    }
}
