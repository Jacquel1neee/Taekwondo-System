<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'winner_competitor_id', 'method', 'decided_by', 'reverted_at', 'reverted_by'])]
class MatchResult extends Model
{
    protected function casts(): array
    {
        return [
            'reverted_at' => 'datetime',
        ];
    }

    public function bout(): BelongsTo
    {
        return $this->belongsTo(Bout::class, 'match_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(Competitor::class, 'winner_competitor_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('reverted_at');
    }
}
