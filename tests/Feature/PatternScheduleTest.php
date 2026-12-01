<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\AthleteEntry;
use App\Models\Bout;
use App\Models\Category;
use App\Models\Club;
use App\Models\PatternScore;
use App\Models\Ring;
use App\Models\Tournament;
use App\Models\User;
use App\Services\BoutControlService;
use App\Services\JudgeRegistryService;
use App\Services\PatternRankingService;
use App\Services\PatternScoringService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatternScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_approved_pattern_entries_are_scheduled_without_weigh_in(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $category = $this->category();
        $ring = Ring::create(['name' => 'Pattern ring', 'tournament_id' => $category->tournament_id, 'discipline' => 'pattern']);
        $approved = $this->entry($category, 'Approved', 'approved');
        $this->entry($category, 'Rejected', 'rejected');

        $this->actingAs($admin)->post(route('admin.pattern.schedule', $category), ['ring_id' => $ring->id])
            ->assertRedirect(route('admin.categories.show', $category))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('matches', 1);
        $this->get(route('admin.categories.show', $category))->assertOk()->assertSee('Approved')->assertSee('Performances have been scheduled');
        $this->assertDatabaseHas('matches', [
            'category_id' => $category->id, 'athlete_entry_id' => $approved->id,
            'ring_id' => $ring->id, 'rule_key' => 'pattern_gtf', 'status' => 'pending',
        ]);
        $this->post(route('admin.pattern.schedule', $category), ['ring_id' => $ring->id])->assertSessionHasErrors('schedule');
        $this->delete(route('admin.categories.participants.destroy', [$category, $approved]))->assertSessionHasErrors('delete');
        $this->assertDatabaseCount('matches', 1);
    }

    public function test_pattern_schedule_rejects_a_ring_from_another_tournament(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $category = $this->category();
        $ring = Ring::create(['name' => 'Other ring', 'tournament_id' => $this->category()->tournament_id, 'discipline' => 'pattern']);
        $this->entry($category, 'Athlete', 'approved');

        $this->actingAs($admin)->post(route('admin.pattern.schedule', $category), ['ring_id' => $ring->id])
            ->assertSessionHasErrors('schedule');

        $this->assertDatabaseCount('matches', 0);
    }

    public function test_pattern_schedule_requires_pending_entries_to_be_reviewed(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $category = $this->category();
        $ring = Ring::create(['name' => 'Pattern ring', 'tournament_id' => $category->tournament_id, 'discipline' => 'pattern']);
        $this->entry($category, 'Approved', 'approved');
        $this->entry($category, 'Pending', 'pending');

        $this->actingAs($admin)->post(route('admin.pattern.schedule', $category), ['ring_id' => $ring->id])
            ->assertSessionHasErrors('schedule');
        $this->assertDatabaseCount('matches', 0);
    }

    public function test_only_authorized_staff_can_schedule_pattern_performances(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $category = $this->category();
        $ring = Ring::create(['name' => 'Pattern ring', 'tournament_id' => $category->tournament_id, 'discipline' => 'pattern']);
        $this->entry($category, 'Approved', 'approved');
        $coach = User::factory()->create();
        $coach->assignRole('coach');

        $this->post(route('admin.pattern.schedule', $category), ['ring_id' => $ring->id])->assertRedirect(route('login'));
        $this->actingAs($coach)->post(route('admin.pattern.schedule', $category), ['ring_id' => $ring->id])->assertForbidden();
        $this->assertDatabaseCount('matches', 0);
    }

    public function test_pattern_scores_cannot_exceed_the_configured_judge_count(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $category = $this->category();
        $ring = Ring::create(['name' => 'Pattern ring', 'tournament_id' => $category->tournament_id, 'discipline' => 'pattern']);
        $this->entry($category, 'Athlete', 'approved');
        $this->actingAs($admin)->post(route('admin.pattern.schedule', $category), ['ring_id' => $ring->id]);
        $control = app(BoutControlService::class);
        $this->assertTrue($control->startMatch($ring)['ok']);
        $registry = app(JudgeRegistryService::class);
        $scoring = app(PatternScoringService::class);

        foreach (range(1, 5) as $judge) {
            $id = "judge-{$judge}";
            $registry->register($ring, $id, $id);
            $registry->approve($ring, $id);
            $this->assertSame($judge <= 4, $scoring->submit($ring, $id, 8.0)['ok']);
        }

        $this->assertTrue($scoring->submit($ring, 'judge-1', 9.0)['ok']);
        $this->assertDatabaseCount('pattern_scores', 4);
    }

    public function test_scores_require_all_judges_and_rankings_are_isolated_by_category(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $firstCategory = $this->category();
        $secondCategory = $this->category();
        $firstRing = Ring::create(['name' => 'First', 'tournament_id' => $firstCategory->tournament_id, 'discipline' => 'pattern']);
        $secondRing = Ring::create(['name' => 'Second', 'tournament_id' => $secondCategory->tournament_id, 'discipline' => 'pattern']);
        $this->entry($firstCategory, 'First athlete', 'approved');
        $this->entry($secondCategory, 'Second athlete', 'approved');
        $this->actingAs($admin);
        $this->post(route('admin.pattern.schedule', $firstCategory), ['ring_id' => $firstRing->id]);
        $this->post(route('admin.pattern.schedule', $secondCategory), ['ring_id' => $secondRing->id]);
        $first = Bout::query()->where('category_id', $firstCategory->id)->firstOrFail();
        $second = Bout::query()->where('category_id', $secondCategory->id)->firstOrFail();
        $control = app(BoutControlService::class);

        foreach ([$firstRing, $secondRing] as $ring) {
            $this->assertTrue($control->startMatch($ring)['ok']);
            $this->assertTrue($control->endMatch($ring)['ok']);
        }
        $this->assertFalse($control->confirmResult($firstRing)['ok']);
        $this->assertSame('ended', $first->fresh()->status);

        foreach ([$first, $second] as $bout) {
            foreach (range(1, 4) as $judge) {
                PatternScore::create(['match_id' => $bout->id, 'judge_id' => "judge-{$judge}", 'score' => 8]);
            }
        }
        $this->assertTrue($control->confirmResult($firstRing)['ok']);
        $this->assertTrue($control->confirmResult($secondRing)['ok']);
        $ranking = app(PatternRankingService::class)->forBout($first->fresh());
        $this->assertCount(1, $ranking['ranking']);
        $this->assertSame('First athlete', $ranking['ranking'][0]['name']);
    }

    private function category(): Category
    {
        $tournament = Tournament::create([
            'name' => 'Test tournament', 'venue' => 'Arena', 'start_date' => '2026-12-10',
            'end_date' => '2026-12-10', 'organizer' => 'Club',
        ]);

        return Category::create(['tournament_id' => $tournament->id, 'name' => 'Pattern', 'type' => 'pattern', 'gender' => 'mixed']);
    }

    private function entry(Category $category, string $name, string $status): AthleteEntry
    {
        $club = Club::firstOrCreate(['name' => 'Club'], ['country' => 'MY']);
        $athlete = Athlete::create([
            'club_id' => $club->id, 'full_name' => $name, 'gender' => 'female', 'dob' => '2012-01-01',
            'nationality' => 'MY', 'belt_level' => 'Red', 'emergency_contact_name' => 'Contact',
            'emergency_contact_phone' => '123',
        ]);

        return AthleteEntry::create([
            'tournament_id' => $category->tournament_id, 'category_id' => $category->id,
            'athlete_id' => $athlete->id, 'status' => $status,
        ]);
    }
}
