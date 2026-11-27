<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ring_id', 'judge_id', 'name', 'status', 'joined_at', 'decided_at'])]
class JudgeRegistration extends Model
{
    public function ring(): BelongsTo
    {
        return $this->belongsTo(Ring::class, 'ring_id');
    }

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }
}
