<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\AthleteEntry;
use App\Models\Bout;
use App\Models\Category;
use App\Models\Club;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TestDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function as(string $role): static
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $this->actingAs($user);
    }

    private function tournament(): Tournament
    {
        return Tournament::query()->create([
            'name' => 'GTF Open', 'venue' => 'Arena', 'start_date' => '2026-12-10',
            'end_date' => '2026-12-12', 'organizer' => 'GTF', 'status' => 'registration_open',
        ]);
    }

    private function athlete(string $gender = 'female', string $dob = '2012-05-01'): Athlete
    {
        $club = Club::query()->firstOrCreate(['name' => 'Dragon'], ['country' => 'MY']);

        return Athlete::query()->create([
            'club_id' => $club->id, 'full_name' => 'Alice Chen', 'gender' => $gender, 'dob' => $dob,
            'nationality' => 'MY', 'belt_level' => 'Red', 'emergency_contact_name' => 'Mum',
            'emergency_contact_phone' => '123',
        ]);
    }

    public function test_super_admin_can_add_a_ring(): void
    {
        $tournament = $this->tournament();

        $this->as('super_admin')->post(route('admin.rings.store'), [
            'name' => 'Ring 3', 'discipline' => 'pattern', 'tournament_id' => $tournament->id,
        ])->assertRedirect(route('admin.rings.index'));

        $this->assertDatabaseHas('rings', ['name' => 'Ring 3', 'discipline' => 'pattern', 'tournament_id' => $tournament->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ring.created']);
    }

    public function test_a_ring_with_matches_cannot_be_deleted(): void
    {
        $this->seed(TestDataSeeder::class);
        $ring = Bout::query()->firstOrFail()->ring;

        $this->as('super_admin')->delete(route('admin.rings.destroy', $ring))->assertSessionHasErrors('delete');

        $this->assertModelExists($ring);
    }

    public function test_super_admin_can_add_and_remove_a_participant_in_a_category(): void
    {
        $tournament = $this->tournament();
        $category = Category::query()->create([
            'tournament_id' => $tournament->id, 'type' => 'sparring', 'name' => 'Cadet Female Sparring',
            'gender' => 'female', 'age_min' => 10, 'age_max' => 14,
        ]);
        $athlete = $this->athlete();

        $this->as('super_admin')
            ->post(route('admin.categories.participants.store', $category), ['athlete_id' => $athlete->id, 'registered_weight' => 38.5])
            ->assertSessionHasNoErrors();

        $entry = AthleteEntry::query()->firstOrFail();
        $this->assertSame('approved', $entry->status);
        $this->assertSame($tournament->id, $entry->tournament_id);

        $this->post(route('admin.categories.participants.store', $category), ['athlete_id' => $athlete->id])
            ->assertSessionHasErrors('athlete_id');

        $this->get(route('admin.categories.show', $category))->assertOk()->assertSee('Alice Chen');
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Cadet Female Sparring');
        $this->get(route('admin.rings.create'))->assertOk();
        $this->get(route('admin.rings.index'))->assertOk();
        $this->get(route('admin.tournaments.index'))->assertOk()->assertSee('GTF Open');
        $this->get(route('admin.clubs.index'))->assertOk();
        $this->get(route('admin.coaches.index'))->assertOk();

        $this->delete(route('admin.categories.participants.destroy', [$category, $entry]));
        $this->assertDatabaseCount('athlete_entries', 0);
    }

    public function test_adding_a_mismatched_athlete_succeeds_with_a_warning(): void
    {
        $category = Category::query()->create([
            'tournament_id' => $this->tournament()->id, 'type' => 'sparring', 'name' => 'Junior Male Sparring', 'gender' => 'male',
        ]);

        $this->as('super_admin')
            ->post(route('admin.categories.participants.store', $category), ['athlete_id' => $this->athlete()->id])
            ->assertSessionHas('warning');

        $this->assertDatabaseCount('athlete_entries', 1);
    }

    public function test_registration_officer_can_reject_with_a_reason_but_not_manage_rings(): void
    {
        $category = Category::query()->create([
            'tournament_id' => $this->tournament()->id, 'type' => 'sparring', 'name' => 'Cadet', 'gender' => 'female',
        ]);
        $entry = AthleteEntry::query()->create([
            'tournament_id' => $category->tournament_id, 'athlete_id' => $this->athlete()->id, 'category_id' => $category->id,
        ]);

        $this->as('registration_officer')
            ->post(route('admin.entries.reject', $entry), ['reject_reason' => 'Missing documents'])
            ->assertRedirect();

        $this->assertDatabaseHas('athlete_entries', ['id' => $entry->id, 'status' => 'rejected', 'reject_reason' => 'Missing documents']);
        $this->get(route('admin.rings.index'))->assertForbidden();
    }

    public function test_tournament_club_and_athlete_crud_validation(): void
    {
        $this->as('super_admin');

        $this->post(route('admin.tournaments.store'), ['name' => 'X'])->assertSessionHasErrors(['venue', 'start_date', 'organizer']);

        $club = Club::query()->create(['name' => 'Dragon', 'country' => 'MY']);
        $this->post(route('admin.athletes.store'), [
            'club_id' => $club->id, 'full_name' => 'Bella Wu', 'gender' => 'female', 'dob' => '2011-01-01',
            'nationality' => 'MY', 'belt_level' => 'Blue', 'emergency_contact_name' => 'Dad', 'emergency_contact_phone' => '1',
        ])->assertRedirect(route('admin.athletes.index'));

        $this->get(route('admin.athletes.index'))->assertOk()->assertSee('Bella Wu');
        $this->get(route('admin.tournaments.create'))->assertOk();
        $this->get(route('admin.categories.create'))->assertOk();
    }
}
