<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Ring;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RbacAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        Route::middleware(['web', 'auth', 'role:tournament_admin'])->get('/_test/admin', fn () => 'ok');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_the_seeder_creates_all_nine_roles(): void
    {
        $this->assertSame(9, Role::query()->count());
    }

    public function test_role_middleware_allows_matching_role_and_super_admin_only(): void
    {
        $this->actingAs($this->userWithRole('tournament_admin'))->get('/_test/admin')->assertOk();
        $this->actingAs($this->userWithRole('super_admin'))->get('/_test/admin')->assertOk();
        $this->actingAs($this->userWithRole('coach'))->get('/_test/admin')->assertForbidden();
    }

    public function test_guests_are_redirected_to_login_for_role_protected_routes(): void
    {
        $this->get('/_test/admin')->assertRedirect(route('login'));
    }

    public function test_permissions_follow_the_role_mapping_and_super_admin_bypasses(): void
    {
        $officer = $this->userWithRole('weight_officer');

        $this->assertTrue(Gate::forUser($officer)->allows('weights.record'));
        $this->assertFalse(Gate::forUser($officer)->allows('tournaments.manage'));
        $this->assertTrue(Gate::forUser($this->userWithRole('super_admin'))->allows('tournaments.manage'));
    }

    public function test_the_chef_role_grants_chef_access_without_the_email_list(): void
    {
        $chef = $this->userWithRole('chef');
        $ring = Ring::query()->create(['name' => 'Ring 1', 'chef_user_id' => $chef->id]);

        $this->actingAs($chef)->get(route('chef.ring', ['ringId' => $ring->id]))->assertOk();
    }

    public function test_login_logs_in_active_users_audits_it_and_rejects_disabled_users(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'auth.login']);

        $this->post(route('logout'));
        $user->update(['is_active' => false]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(1, AuditLog::query()->where('action', 'auth.login')->count());
    }

    public function test_the_homepage_dashboard_is_public_and_shows_ring_data(): void
    {
        Ring::query()->create(['name' => 'Ring 1']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Ring 1')
            ->assertSee('Upcoming Matches')
            ->assertSee('System Health');
    }
}
