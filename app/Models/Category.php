<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['tournament_id', 'type', 'name', 'gender', 'age_min', 'age_max', 'weight_min', 'weight_max', 'division'])]
class Category extends Model
{
    public const TYPES = ['sparring' => 'Sparring', 'pattern' => 'Pattern'];

    public const GENDERS = ['male' => 'Male', 'female' => 'Female', 'mixed' => 'Mixed'];

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(AthleteEntry::class);
    }

    public function bracket(): HasOne
    {
        return $this->hasOne(Bracket::class);
    }

    public function patternBouts(): HasMany
    {
        return $this->hasMany(Bout::class, 'category_id');
    }

    public function weightWithinRange(float $weight): bool
    {
        return ($this->weight_min === null || $weight >= (float) $this->weight_min)
            && ($this->weight_max === null || $weight <= (float) $this->weight_max);
    }

    /** @return list<string> Reasons why the athlete does not match this category's rules. */
    public function mismatchesFor(Athlete $athlete): array
    {
        $issues = [];

        if ($this->gender !== 'mixed' && $this->gender !== $athlete->gender) {
            $issues[] = 'gender';
        }

        $age = $athlete->age();

        if (($this->age_min !== null && $age < $this->age_min) || ($this->age_max !== null && $age > $this->age_max)) {
            $issues[] = 'age';
        }

        return $issues;
    }
}
