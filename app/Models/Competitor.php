<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['team_id', 'name', 'dob', 'gender', 'belt', 'qr_token'])]
class Competitor extends Model
{
    protected function casts(): array
    {
        return [
            'dob' => 'date',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team_id');
    }

    public function redBouts(): HasMany
    {
        return $this->hasMany(Bout::class, 'red_competitor_id');
    }

    public function blueBouts(): HasMany
    {
        return $this->hasMany(Bout::class, 'blue_competitor_id');
    }

    public function wonResults(): HasMany
    {
        return $this->hasMany(MatchResult::class, 'winner_competitor_id');
    }
}
