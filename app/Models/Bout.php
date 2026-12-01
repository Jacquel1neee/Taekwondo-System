<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['ring_id', 'bracket_match_id', 'category_id', 'athlete_entry_id', 'red_competitor_id', 'blue_competitor_id', 'status', 'round_type', 'rule_key', 'sequence_no', 'timer_started_ms', 'timer_elapsed_ms', 'round_number', 'locked_at', 'category_label'])]
class Bout extends Model
{
    // Match 是 PHP 保留关键字，因此模型名为 Bout，对应 matches 表
    protected $table = 'matches';

    public function ring(): BelongsTo
    {
        return $this->belongsTo(Ring::class, 'ring_id');
    }

    public function redCompetitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class, 'red_competitor_id');
    }

    public function blueCompetitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class, 'blue_competitor_id');
    }

    public function sparringScores(): HasMany
    {
        return $this->hasMany(SparringScore::class, 'match_id');
    }

    public function violations(): HasMany
    {
        return $this->hasMany(Violation::class, 'match_id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(MatchResult::class, 'match_id')->whereNull('reverted_at');
    }
}
