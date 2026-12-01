<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'venue', 'start_date', 'end_date', 'organizer', 'status'])]
class Tournament extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'registration_open' => 'Registration Open',
        'running' => 'Running',
        'completed' => 'Completed',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function rings(): HasMany
    {
        return $this->hasMany(Ring::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(AthleteEntry::class);
    }
}
