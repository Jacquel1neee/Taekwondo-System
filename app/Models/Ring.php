<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'current_pin', 'pin_expires_at', 'chef_user_id', 'current_bout_id', 'tournament_id', 'discipline'])]
class Ring extends Model
{
    protected function casts(): array
    {
        return [
            'pin_expires_at' => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function chef(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chef_user_id');
    }

    public function currentBout(): BelongsTo
    {
        return $this->belongsTo(Bout::class, 'current_bout_id');
    }

    public function bouts(): HasMany
    {
        return $this->hasMany(Bout::class, 'ring_id');
    }
}
