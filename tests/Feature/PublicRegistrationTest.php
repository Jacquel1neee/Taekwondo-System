<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\AthleteEntry;
use App\Models\Category;
use App\Models\Club;
use App\Models\Ring;
use App\Models\Tournament;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_pending_entries_for_selected_categories(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 1));
        $tournament = $this->tournament();
        $club = Club::create(['name' => 'Dragon', 'country' => 'MY']);
        $sparring = $this->category($tournament, 'sparring');
        $pattern = $this->category($tournament, 'pattern');
        $data = $this->data($club, [$sparring->id, $pattern->id]);

        $this->get(route('registration.create', $tournament))->assertOk()->assertSee('Dragon');
        $this->post(route('registration.store', $tournament), $data)->assertRedirect(route('registration.create', $tournament))->assertSessionHas('status');

        $athlete = Athlete::query()->where('full_name', 'Test athlete')->firstOrFail();
        $this->assertDatabaseCount('athlete_entries', 2);
        $this->assertDatabaseHas('athlete_entries', ['athlete_id' => $athlete->id, 'category_id' => $sparring->id, 'status' => 'pending']);
        $this->assertDatabaseHas('athlete_entries', ['athlete_id' => $athlete->id, 'category_id' => $pattern->id, 'status' => 'pending']);
    }

    public function test_minor_registration_requires_and_records_guardian_consent(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 1));
        $tournament = $this->tournament();
        $club = Club::create(['name' => 'Dragon', 'country' => 'MY']);
        $category = $this->category($tournament, 'pattern');
        $data = $this->data($club, [$category->id]);
        $data['dob'] = '2015-01-01';

        $this->post(route('registration.store', $tournament), $data)->assertSessionHasErrors(['guardian_name', 'guardian_consent']);
        $this->assertDatabaseCount('athletes', 0);

        $data['guardian_name'] = 'Guardian';
        $data['guardian_consent'] = '1';
        $this->post(route('registration.store', $tournament), $data)->assertSessionHasNoErrors();
        $entry = AthleteEntry::firstOrFail();
        $this->assertSame('Guardian', $entry->guardian_name);
        $this->assertNotNull($entry->guardian_consented_at);
    }

    public function test_closed_tournament_or_foreign_category_cannot_receive_registration(): void
    {
        $tournament = $this->tournament();
        $other = $this->tournament();
        $club = Club::create(['name' => 'Dragon', 'country' => 'MY']);
        $foreign = $this->category($other, 'pattern');
        $data = $this->data($club, [$foreign->id]);

        $this->post(route('registration.store', $tournament), $data)->assertSessionHasErrors('categories');
        $tournament->update(['status' => 'completed']);
        $this->get(route('registration.create', $tournament))->assertNotFound();
        $this->post(route('registration.store', $tournament), $data)->assertNotFound();
        $this->assertDatabaseCount('athlete_entries', 0);
    }

    public function test_registration_officer_can_review_pending_public_entries(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $tournament = $this->tournament();
        $club = Club::create(['name' => 'Dragon', 'country' => 'MY']);
        $category = $this->category($tournament, 'pattern');
        $this->post(route('registration.store', $tournament), $this->data($club, [$category->id]));
        $entry = AthleteEntry::firstOrFail();
        $officer = User::factory()->create();
        $officer->assignRole('registration_officer');

        $this->actingAs($officer)->get(route('admin.registrations.index'))->assertOk()->assertSee('Test athlete');
        $this->post(route('admin.entries.approve', $entry))->assertSessionHasNoErrors();
        $this->assertSame('approved', $entry->fresh()->status);
    }

    public function test_repeated_application_is_rejected_without_creating_duplicate_records(): void
    {
        $tournament = $this->tournament();
        $club = Club::create(['name' => 'Dragon', 'country' => 'MY']);
        $category = $this->category($tournament, 'sparring');
        $data = $this->data($club, [$category->id]);
        $this->post(route('registration.store', $tournament), $data)->assertSessionHasNoErrors();

        $this->post(route('registration.store', $tournament), $data)->assertSessionHasErrors('full_name');
        $this->assertDatabaseCount('athletes', 1);
        $this->assertDatabaseCount('athlete_entries', 1);
    }

    public function test_age_or_gender_mismatches_and_inactive_clubs_are_rejected(): void
    {
        $tournament = $this->tournament();
        $club = Club::create(['name' => 'Dragon', 'country' => 'MY', 'status' => 'inactive']);
        $category = $this->category($tournament, 'sparring');
        $category->update(['gender' => 'male']);
        $data = $this->data($club, [$category->id]);

        $this->post(route('registration.store', $tournament), $data)->assertSessionHasErrors('club_id');
        $club->update(['status' => 'active']);
        $this->post(route('registration.store', $tournament), $data)->assertSessionHasErrors('categories');
        $this->assertDatabaseCount('athletes', 0);
    }

    public function test_pending_registration_prevents_a_sparring_draw(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $tournament = $this->tournament();
        $club = Club::create(['name' => 'Dragon', 'country' => 'MY']);
        $category = $this->category($tournament, 'sparring');
        Ring::create(['name' => 'Sparring', 'tournament_id' => $tournament->id, 'discipline' => 'sparring']);
        $this->post(route('registration.store', $tournament), $this->data($club, [$category->id]));
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');

        $this->actingAs($admin)->post(route('admin.draws.store', $category), ['minutes_per_match' => 5])
            ->assertSessionHasErrors('draw');
        $this->assertDatabaseCount('brackets', 0);
    }

    public function test_review_queue_requires_authorization(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $coach = User::factory()->create();
        $coach->assignRole('coach');

        $this->get(route('admin.registrations.index'))->assertRedirect(route('login'));
        $this->actingAs($coach)->get(route('admin.registrations.index'))->assertForbidden();
    }

    public function test_invalid_categories_field_does_not_break_the_registration_form(): void
    {
        $tournament = $this->tournament();
        $club = Club::create(['name' => 'Dragon', 'country' => 'MY']);
        $this->category($tournament, 'sparring');
        $data = $this->data($club, []);
        $data['categories'] = 'invalid';

        $this->followingRedirects()->from(route('registration.create', $tournament))
            ->post(route('registration.store', $tournament), $data)
            ->assertOk()->assertSee('The categories field must be an array.');
    }

    private function tournament(): Tournament
    {
        return Tournament::create([
            'name' => 'Open', 'venue' => 'Arena', 'start_date' => '2026-12-10', 'end_date' => '2026-12-11',
            'organizer' => 'Club', 'status' => 'registration_open',
        ]);
    }

    private function category(Tournament $tournament, string $type): Category
    {
        return Category::create(['tournament_id' => $tournament->id, 'type' => $type, 'name' => $type, 'gender' => 'mixed']);
    }

    private function data(Club $club, array $categories): array
    {
        return [
            'full_name' => 'Test athlete', 'gender' => 'female', 'dob' => '2000-01-01', 'nationality' => 'MY',
            'belt_level' => 'Red', 'club_id' => $club->id, 'emergency_contact_name' => 'Contact',
            'emergency_contact_phone' => '123456', 'categories' => $categories,
        ];
    }
}
