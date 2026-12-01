<?php

namespace App\Services;

use App\Models\AthleteEntry;
use App\Models\Competitor;
use App\Models\Team;
use Illuminate\Support\Str;

class CompetitorSnapshotService
{
    public function create(AthleteEntry $entry): Competitor
    {
        $entry->loadMissing('athlete.club');
        $athlete = $entry->athlete;
        $team = Team::query()->create(['name' => $athlete->club->name]);

        return Competitor::query()->create([
            'team_id' => $team->id,
            'name' => $athlete->full_name,
            'dob' => $athlete->dob,
            'gender' => $athlete->gender,
            'belt' => $athlete->belt_level,
            'qr_token' => Str::random(64),
        ]);
    }
}
