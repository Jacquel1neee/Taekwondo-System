<?php

namespace App\Services;

use App\Models\AthleteEntry;
use App\Models\User;
use App\Models\Weight;
use Illuminate\Validation\ValidationException;

class WeighInService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Records an official weigh-in. Every call adds a history row; the latest row decides eligibility.
     * Approving an athlete who is outside the category weight range requires a note.
     */
    public function record(AthleteEntry $entry, float $officialWeight, bool $approve, ?string $note, User $officer): Weight
    {
        if ($entry->isInDraw()) {
            throw ValidationException::withMessages([
                'official_weight' => 'This participant is in a draw and its weigh-in cannot be changed.',
            ]);
        }

        $category = $entry->category;
        $inRange = $category?->weightWithinRange($officialWeight) ?? false;

        if ($approve && ! $inRange && blank($note)) {
            throw ValidationException::withMessages([
                'note' => 'A note is required to approve an athlete outside the category weight range.',
            ]);
        }

        $previous = $entry->latestWeight;

        $weight = $entry->weights()->create([
            'registered_weight' => $entry->registered_weight,
            'official_weight' => $officialWeight,
            'weighed_by' => $officer->id,
            'category_approved' => $approve && $category !== null,
            'note' => $note,
            'weighed_at' => now(),
        ]);

        $this->audit->log(
            'weight.recorded',
            $entry,
            $note,
            $previous?->only(['official_weight', 'category_approved']),
            $weight->only(['official_weight', 'category_approved']),
            $officer,
        );

        return $weight;
    }
}
