<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 只追加的审计记录。所有比赛动作（Chef、裁判、系统）都写入此表，不允许更新或删除。
 */
#[Fillable(['ring_id', 'match_id', 'actor_role', 'actor_id', 'actor_name', 'action', 'reason', 'payload', 'created_at'])]
class MatchAction extends Model
{
    public const UPDATED_AT = null;

    public function ring(): BelongsTo
    {
        return $this->belongsTo(Ring::class, 'ring_id');
    }

    public function bout(): BelongsTo
    {
        return $this->belongsTo(Bout::class, 'match_id');
    }

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
