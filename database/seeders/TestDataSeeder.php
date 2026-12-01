<?php

namespace Database\Seeders;

use App\Models\Bout;
use App\Models\Competitor;
use App\Models\Ring;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 测试数据：Ring 1 为 Sparring，Ring 2 为 Pattern，两个 Ring 相互独立运行。
 */
class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $password = Str::random(24);

            $chef = User::query()->firstOrCreate(
                ['email' => 'chef@example.com'],
                ['name' => 'Chef', 'password' => $password],
            );

            $chef->assignRole('chef');

            if ($chef->wasRecentlyCreated) {
                $this->command?->info("Chef login created: chef@example.com / {$password}");
            }

            $alpha = Team::create(['name' => 'Team Alpha']);
            $beta = Team::create(['name' => 'Team Beta']);

            $ring1 = $this->makeRing('Ring 1', $chef);
            $ring2 = $this->makeRing('Ring 2', $chef);

            $red = $this->competitor($alpha, 'Alice Chen', '2010-05-14', 'female', 'Blue Belt');
            $blue = $this->competitor($beta, 'Bella Wu', '2009-11-02', 'female', 'Red Belt');
            $this->competitor($alpha, 'Daniel Lin', '2008-09-20', 'male', 'Blue Belt');
            $this->competitor($beta, 'Ethan Liu', '2008-01-30', 'male', 'Red Belt');
            $patternCompetitor = $this->competitor($alpha, 'Chloe Park', '2011-03-08', 'female', 'Yellow Belt');

            Bout::create([
                'ring_id' => $ring1->id,
                'red_competitor_id' => $red->id,
                'blue_competitor_id' => $blue->id,
                'status' => 'pending',
                'round_type' => 'main',
                'rule_key' => 'sparring_gtf',
                'round_number' => 1,
                'sequence_no' => 1,
                'category_label' => 'Cadet Female · Sparring',
            ]);

            Bout::create([
                'ring_id' => $ring2->id,
                'red_competitor_id' => $patternCompetitor->id,
                'blue_competitor_id' => null,
                'status' => 'pending',
                'round_type' => 'main',
                'rule_key' => 'pattern_gtf',
                'round_number' => 1,
                'sequence_no' => 1,
                'category_label' => 'Cadet Female · Pattern',
            ]);
        });
    }

    private function makeRing(string $name, User $chef): Ring
    {
        $ring = Ring::create(['name' => $name]);
        $ring->chef_user_id = $chef->id;
        $ring->save();

        return $ring;
    }

    private function competitor(Team $team, string $name, string $dob, string $gender, string $belt): Competitor
    {
        return Competitor::create([
            'team_id' => $team->id,
            'name' => $name,
            'dob' => $dob,
            'gender' => $gender,
            'belt' => $belt,
            'qr_token' => Str::random(64),
        ]);
    }
}
