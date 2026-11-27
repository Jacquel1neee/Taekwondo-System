<?php

namespace Tests\Concerns;

use App\Models\Bout;
use App\Models\Competitor;
use App\Models\Ring;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Str;

trait BuildsRingFixtures
{
    protected function createChef(string $email = 'chef@test.local'): User
    {
        config(['chef.emails' => array_values(array_unique([...config('chef.emails', []), $email]))]);

        return User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => 'Chef', 'password' => Str::random(16)],
        );
    }

    /**
     * @return array{0: Ring, 1: array<int, Bout>}
     */
    protected function createRingWithBouts(int $boutCount = 2, ?string $pin = null, ?User $chef = null): array
    {
        $chef ??= $this->createChef();

        $ring = Ring::create([
            'name' => 'Ring 1',
            'current_pin' => $pin,
            'pin_expires_at' => $pin ? now()->addDay() : null,
        ]);

        $ring->chef_user_id = $chef->id;
        $ring->save();

        $alpha = Team::create(['name' => 'Team Alpha']);
        $beta = Team::create(['name' => 'Team Beta']);

        $red = Competitor::create([
            'team_id' => $alpha->id,
            'name' => 'Red Fighter',
            'dob' => '2008-01-01',
            'gender' => 'female',
            'qr_token' => Str::random(64),
        ]);

        $blue = Competitor::create([
            'team_id' => $beta->id,
            'name' => 'Blue Fighter',
            'dob' => '2008-01-01',
            'gender' => 'female',
            'qr_token' => Str::random(64),
        ]);

        $bouts = [];

        for ($sequence = 1; $sequence <= $boutCount; $sequence++) {
            $bouts[] = Bout::create([
                'ring_id' => $ring->id,
                'red_competitor_id' => $red->id,
                'blue_competitor_id' => $blue->id,
                'status' => 'pending',
                'round_type' => 'main',
                'sequence_no' => $sequence,
            ]);
        }

        return [$ring, $bouts];
    }
}
