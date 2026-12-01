<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['bracket_id', 'round', 'round_name', 'position', 'match_number', 'red_entry_id', 'blue_entry_id', 'winner_entry_id', 'next_match_id', 'next_slot', 'ring_id', 'scheduled_at', 'status'])]
class BracketMatch extends Model
{
    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime'];
    }

    public function bracket(): BelongsTo
    {
        return $this->belongsTo(Bracket::class);
    }

    public function red(): BelongsTo
    {
        return $this->belongsTo(AthleteEntry::class, 'red_entry_id');
    }

    public function blue(): BelongsTo
    {
        return $this->belongsTo(AthleteEntry::class, 'blue_entry_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(AthleteEntry::class, 'winner_entry_id');
    }

    public function ring(): BelongsTo
    {
        return $this->belongsTo(Ring::class);
    }

    public function bout(): HasOne
    {
        return $this->hasOne(Bout::class, 'bracket_match_id');
    }
}
