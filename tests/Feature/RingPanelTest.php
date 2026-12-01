<?php

namespace Tests\Feature;

use App\Models\Ring;
use App\Models\User;
use App\Services\JudgeRegistryService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RingPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function userWith(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_each_ring_has_its_own_chef_who_only_controls_that_ring(): void
    {
        $chefA = $this->userWith('chef');
        $chefB = $this->userWith('chef');
        $ring1 = Ring::query()->create(['name' => 'Ring 1']);
        $ring2 = Ring::query()->create(['name' => 'Ring 2']);

        $admin = $this->userWith('super_admin');
        $this->actingAs($admin)->post(route('admin.rings.chef', $ring1), ['chef_user_id' => $chefA->id])->assertSessionHasNoErrors();
        $this->post(route('admin.rings.chef', $ring2), ['chef_user_id' => $chefB->id]);

        $this->actingAs($chefA)->get(route('chef.ring', $ring1->id))->assertOk();
        $this->actingAs($chefA)->get(route('chef.ring', $ring2->id))->assertForbidden();
    }

    public function test_only_chef_role_users_can_be_assigned(): void
    {
        $ring = Ring::query()->create(['name' => 'Ring 1']);

        $this->actingAs($this->userWith('super_admin'))
            ->post(route('admin.rings.chef', $ring), ['chef_user_id' => $this->userWith('coach')->id])
            ->assertSessionHasErrors('chef_user_id');
    }

    public function test_admin_ring_panel_shows_pin_and_judges_who_entered_it(): void
    {
        $chef = $this->userWith('chef');
        $ring = Ring::query()->create(['name' => 'Ring 1', 'chef_user_id' => $chef->id]);
        $judges = app(JudgeRegistryService::class);
        $judges->generatePin($ring);
        $judges->register($ring->fresh(), 'judge-a', 'Judge Alice');
        $judges->register($ring->fresh(), 'judge-b', 'Judge Bob');
        $judges->approve($ring->fresh(), 'judge-a');

        $this->actingAs($chef)->get(route('chef.ring', $ring->id))
            ->assertOk()->assertSee('Approved Judges')->assertSee('Judge Alice')->assertSee('Judge Bob');

        $this->actingAs($this->userWith('super_admin'))->get(route('admin.rings.show', $ring))
            ->assertOk()->assertSee($ring->fresh()->current_pin)->assertSee('Judge Alice')->assertSee('Judge Bob');
    }
}
