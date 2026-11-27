<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'judge_id', 'score'])]
class PatternScore extends Model
{
    public function bout(): BelongsTo
    {
        return $this->belongsTo(Bout::class, 'match_id');
    }

    protected function casts(): array
    {
        return [
            'score' => 'float',
        ];
    }
}
