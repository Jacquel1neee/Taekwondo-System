<?php

namespace Tests\Feature;

use App\Livewire\ChefRoomControl;
use App\Livewire\JudgeJoin;
use App\Livewire\JudgeSparringPanel;
use App\Models\Ring;
use App\Models\SparringScore;
use App\Models\User;
use App\Services\JudgeRegistryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\Concerns\BuildsRingFixtures;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use BuildsRingFixtures, RefreshDatabase;

    public function test_a_guest_is_redirected_to_chef_login_instead_of_the_chef_room(): void
    {
        [$ring] = $this->createRingWithBouts(1);

        $this->get(route('chef.ring', ['ringId' => $ring->id]))
            ->assertRedirect(route('chef.login'));
    }

    public function test_the_owning_chef_can_open_the_chef_room(): void
    {
        $chef = $this->createChef();
        [$ring] = $this->createRingWithBouts(1, null, $chef);

        $this->actingAs($chef)
            ->get(route('chef.ring', ['ringId' => $ring->id]))
            ->assertOk();
    }

    public function test_an_authenticated_account_without_chef_role_is_forbidden(): void
    {
        [$ring] = $this->createRingWithBouts(1);

        $viewer = User::query()->create([
            'name' => 'Viewer',
            'email' => 'viewer@test.local',
            'password' => 'secret-password',
        ]);

        $this->actingAs($viewer)
            ->get(route('chef.ring', ['ringId' => $ring->id]))
            ->assertForbidden();
    }

    public function test_a_chef_cannot_open_a_ring_assigned_to_another_chef(): void
    {
        [$ring] = $this->createRingWithBouts(1, null, $this->createChef('owner@test.local'));

        $this->actingAs($this->createChef('other@test.local'))
            ->get(route('chef.ring', ['ringId' => $ring->id]))
            ->assertForbidden();
    }

    public function test_a_judge_session_cannot_invoke_chef_actions(): void
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');

        session(['judge_id' => 'judge-1', 'judge_name' => 'Judge 1', 'ring_id' => $ring->id]);

        $this->get(route('chef.ring', ['ringId' => $ring->id]))
            ->assertRedirect(route('chef.login'));

        rescue(fn () => Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('startMatch'));

        $this->assertSame('pending', $bouts[0]->fresh()->status);
    }

    public function test_chef_actions_are_refused_once_the_chef_has_logged_out(): void
    {
        $chef = $this->createChef();
        [$ring, $bouts] = $this->createRingWithBouts(1, null, $chef);

        $this->actingAs($chef);
        $test = Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id]);

        Auth::guard()->logout();

        rescue(fn () => $test->call('startMatch'));

        $this->assertSame('pending', $bouts[0]->fresh()->status);
    }

    public function test_a_logged_in_chef_cannot_open_the_judge_panel(): void
    {
        $chef = $this->createChef();
        [$ring] = $this->createRingWithBouts(1, null, $chef);

        $this->actingAs($chef)
            ->get(route('judge.panel', ['ringId' => $ring->id]))
            ->assertRedirect();
    }

    public function test_five_wrong_pins_lock_joining_so_even_the_correct_pin_is_refused(): void
    {
        [$ring] = $this->createRingWithBouts(1, '123456');

        $test = Livewire::test(JudgeJoin::class)->set('judgeName', 'Judge One');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $test->set('pin', '000000')->call('join');
        }

        $test->set('pin', '123456')->call('join');

        $this->assertNull(session('judge_pending'));
        $this->assertTrue(app(JudgeRegistryService::class)->pending($ring)->isEmpty());
    }

    public function test_a_rapid_double_submit_of_the_same_score_records_only_one_point(): void
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');
        $bouts[0]->update(['status' => 'running']);

        $this->judgeSession($ring, 'judge-double');

        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])
            ->call('score', 'red')
            ->call('score', 'red');

        $this->assertSame(1, SparringScore::query()->active()->count());
    }

    public function test_only_the_judge_who_scored_can_undo_that_score(): void
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');
        $bouts[0]->update(['status' => 'running']);

        $this->judgeSession($ring, 'judge-a');
        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])->call('score', 'red');

        $this->judgeSession($ring, 'judge-b');
        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])->call('undoLast');

        $this->assertSame(1, SparringScore::query()->active()->count());
    }

    public function test_a_failing_chef_action_shows_a_toast_instead_of_breaking_the_page(): void
    {
        $chef = $this->createChef();
        [$ring] = $this->createRingWithBouts(1, null, $chef);

        $this->partialMock(JudgeRegistryService::class, function ($mock) {
            $mock->shouldReceive('approve')->andThrow(new \RuntimeException('Cache unavailable'));
        });

        $this->actingAs($chef);

        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])
            ->call('approveJudge', 'judge-missing')
            ->assertDispatched('toast')
            ->assertSet('ringId', $ring->id);
    }

    private function judgeSession(Ring $ring, string $judgeId): void
    {
        session()->flush();

        $registry = app(JudgeRegistryService::class);
        $registry->register($ring, $judgeId, 'Judge');
        $registry->approve($ring, $judgeId);

        session(['judge_id' => $judgeId, 'judge_name' => 'Judge', 'ring_id' => $ring->id]);
    }
}
