<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['club_id', 'coach_id', 'user_id', 'full_name', 'gender', 'dob', 'nationality', 'height', 'belt_level', 'photo_path', 'emergency_contact_name', 'emergency_contact_phone'])]
class Athlete extends Model
{
    public const GENDERS = ['male' => 'Male', 'female' => 'Female'];

    public const BELTS = [
        'White', 'Yellow', 'Green', 'Blue', 'Red', 'Black 1st Dan', 'Black 2nd Dan', 'Black 3rd Dan', 'Black 4th Dan and above',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'height' => 'decimal:1',
        ];
    }

    public function age(): int
    {
        return $this->dob->age;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(AthleteEntry::class);
    }
}
