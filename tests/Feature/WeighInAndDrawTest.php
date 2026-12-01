<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\AthleteEntry;
use App\Models\BracketMatch;
use App\Models\Category;
use App\Models\Club;
use App\Models\Ring;
use App\Models\Tournament;
use App\Models\User;
use App\Services\BracketService;
use Database\Seeders\RolesAndPermissionsSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeighInAndDrawTest extends TestCase
{
    use RefreshDatabase;

    private Tournament $tournament;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->tournament = Tournament::query()->create([
            'name' => 'GTF Open', 'venue' => 'Arena', 'start_date' => '2026-12-10', 'end_date' => '2026-12-12', 'organizer' => 'GTF',
        ]);
        $this->category = Category::query()->create([
            'tournament_id' => $this->tournament->id, 'type' => 'sparring', 'name' => 'Cadet Female Sparring',
            'gender' => 'female', 'weight_min' => 30, 'weight_max' => 40,
        ]);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function entries(int $count, bool $weighed = true): void
    {
        $club = Club::query()->firstOrCreate(['name' => 'Dragon'], ['country' => 'MY']);
        $officer = $this->user('weight_officer');

        foreach (range(1, $count) as $i) {
            $athlete = Athlete::query()->create([
                'club_id' => $club->id, 'full_name' => "Athlete {$i}", 'gender' => 'female', 'dob' => '2012-01-01',
                'nationality' => 'MY', 'belt_level' => 'Red', 'emergency_contact_name' => 'X', 'emergency_contact_phone' => '1',
            ]);
            $entry = AthleteEntry::query()->create([
                'tournament_id' => $this->tournament->id, 'athlete_id' => $athlete->id,
                'category_id' => $this->category->id, 'status' => 'approved', 'registered_weight' => 35,
            ]);

            if ($weighed) {
                $entry->weights()->create(['official_weight' => 35, 'weighed_by' => $officer->id, 'category_approved' => true, 'weighed_at' => now()]);
            }
        }
    }

    public function test_seed_order_places_top_seeds_apart(): void
    {
        $this->assertSame([1, 8, 4, 5, 2, 7, 3, 6], app(BracketService::class)->seedOrder(8));
    }

    public function test_weigh_in_keeps_history_and_approves_in_range_athletes(): void
    {
        $this->entries(1, weighed: false);
        $entry = AthleteEntry::query()->firstOrFail();

        $this->actingAs($this->user('weight_officer'))
            ->post(route('admin.weighin.store', $entry), ['official_weight' => 36.2, 'approve' => 1])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.weighin.store', $entry), ['official_weight' => 35.8, 'approve' => 1]);

        $this->assertSame(2, $entry->weights()->count());
        $this->assertTrue((bool) $entry->fresh()->latestWeight->category_approved);
        $this->get(route('admin.weighin.show', $this->category))->assertOk()->assertSee('Athlete 1');
        $this->get(route('admin.weighin.history', $entry))->assertOk();
    }

    public function test_approving_an_out_of_range_weight_requires_a_note(): void
    {
        $this->entries(1, weighed: false);
        $entry = AthleteEntry::query()->firstOrFail();

        $this->actingAs($this->user('weight_officer'))
            ->post(route('admin.weighin.store', $entry), ['official_weight' => 45, 'approve' => 1])
            ->assertSessionHasErrors('note');

        $this->post(route('admin.weighin.store', $entry), ['official_weight' => 45, 'approve' => 1, 'note' => 'Committee approved'])
            ->assertSessionHasNoErrors();
        $this->assertTrue((bool) $entry->fresh()->latestWeight->category_approved);
    }

    public function test_weigh_in_and_draw_routes_are_role_protected(): void
    {
        $this->actingAs($this->user('coach'))->get(route('admin.weighin.index'))->assertForbidden();
        $this->actingAs($this->user('weight_officer'))->get(route('admin.draws.index'))->assertForbidden();
    }

    public function test_draw_for_six_athletes_has_byes_and_advances_them(): void
    {
        $this->entries(6);
        Ring::query()->create(['name' => 'Ring 1', 'tournament_id' => $this->tournament->id, 'discipline' => 'sparring']);
        Ring::query()->create(['name' => 'Ring 2', 'tournament_id' => $this->tournament->id, 'discipline' => 'sparring']);

        $this->actingAs($this->user('tournament_admin'))
            ->post(route('admin.draws.store', $this->category), ['start_at' => '2026-12-10T09:00', 'minutes_per_match' => 5])
            ->assertRedirect(route('admin.draws.show', $this->category));

        $bracket = $this->category->fresh()->bracket;
        $matches = $bracket->matches()->get();

        $this->assertSame(8, $bracket->size);
        $this->assertSame(7, $matches->count());
        $this->assertSame(2, $matches->where('status', 'bye')->count());
        $this->assertSame(['Quarter Final', 'Semi Final', 'Final'], $matches->pluck('round_name')->unique()->values()->all());
        $this->assertSame([1, 2, 3, 4, 5], $matches->whereNotNull('match_number')->sortBy('match_number')->pluck('match_number')->values()->all());
        $this->assertSame(2, $matches->where('round', 2)->filter(fn ($m) => $m->red_entry_id || $m->blue_entry_id)->count());
        $this->assertNotNull($matches->whereNotNull('match_number')->first()->ring_id);
        $this->assertNotNull($matches->whereNotNull('match_number')->first()->scheduled_at);

        $this->get(route('admin.draws.show', $this->category))->assertOk()->assertSee('Quarter Final');
    }

    public function test_advancing_a_winner_fills_the_next_match(): void
    {
        $this->entries(4);
        $service = app(BracketService::class);
        $bracket = $service->generate($this->category, $this->user('tournament_admin'));

        $first = $bracket->matches()->where('round', 1)->orderBy('position')->first();
        $service->advance($first, $first->red_entry_id);

        $final = BracketMatch::query()->findOrFail($first->next_match_id);
        $this->assertSame($first->red_entry_id, $final->red_entry_id);
        $this->assertSame('waiting', $final->status);

        $second = $bracket->matches()->where('round', 1)->orderBy('position')->get()->last();
        $service->advance($second, $second->blue_entry_id);
        $this->assertSame('ready', $final->fresh()->status);

        $this->expectException(DomainException::class);
        $service->generate($this->category, $this->user('tournament_admin'));
    }

    public function test_draw_needs_two_weighed_athletes(): void
    {
        $this->entries(1);

        $this->actingAs($this->user('tournament_admin'))
            ->post(route('admin.draws.store', $this->category), ['minutes_per_match' => 5])
            ->assertSessionHasErrors('draw');
    }
}
