<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['tournament_id', 'athlete_id', 'category_id', 'registered_weight', 'status', 'reviewed_by', 'reject_reason', 'documents_verified_at', 'guardian_name', 'guardian_consented_at'])]
class AthleteEntry extends Model
{
    public const STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    protected function casts(): array
    {
        return [
            'registered_weight' => 'decimal:1',
            'documents_verified_at' => 'datetime',
            'guardian_consented_at' => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function weights(): HasMany
    {
        return $this->hasMany(Weight::class)->latest('weighed_at')->latest('id');
    }

    public function latestWeight(): HasOne
    {
        return $this->hasOne(Weight::class)->latestOfMany('weighed_at');
    }

    public function isInDraw(): bool
    {
        return Bout::query()->where('athlete_entry_id', $this->id)->exists()
            || BracketMatch::query()
                ->where('red_entry_id', $this->id)
                ->orWhere('blue_entry_id', $this->id)
                ->orWhere('winner_entry_id', $this->id)
                ->exists();
    }
}
