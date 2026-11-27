<?php

namespace Tests\Feature;

use App\Events\JudgeApproved;
use App\Events\ScoreUpdated;
use App\Livewire\ChefRoomControl;
use App\Models\SparringScore;
use App\Services\BoutControlService;
use App\Services\JudgeRegistryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\Concerns\BuildsRingFixtures;
use Tests\TestCase;

class ChefRoomControlTest extends TestCase
{
    use BuildsRingFixtures, RefreshDatabase;

    private function ringWithTwoBouts(): array
    {
        $chef = $this->createChef();
        [$ring, $bouts] = $this->createRingWithBouts(2, null, $chef);

        $this->actingAs($chef);

        return [$ring, ...$bouts];
    }

    public function test_approving_a_judge_removes_the_request_and_broadcasts_approval(): void
    {
        [$ring] = $this->ringWithTwoBouts();

        Event::fake();

        app(JudgeRegistryService::class)->register($ring, 'judge-uuid-1', 'Judge One');

        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])
            ->call('approveJudge', 'judge-uuid-1')
            ->assertDispatched('toast');

        Event::assertDispatched(
            JudgeApproved::class,
            fn (JudgeApproved $event) => $event->judgeId === 'judge-uuid-1' && $event->ringId === $ring->id
        );

        $this->assertTrue(app(JudgeRegistryService::class)->pending($ring)->isEmpty());
    }

    public function test_starting_a_match_sets_it_running_and_publishes_a_snapshot(): void
    {
        [$ring, $first] = $this->ringWithTwoBouts();

        Event::fake([ScoreUpdated::class]);

        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])
            ->call('startMatch');

        $this->assertSame('running', $first->fresh()->status);

        Event::assertDispatched(
            ScoreUpdated::class,
            fn (ScoreUpdated $event) => $event->payload['bout_id'] === $first->id && $event->payload['status'] === 'running'
        );
    }

    public function test_finishing_confirming_and_moving_on_follows_the_match_workflow(): void
    {
        [$ring, $first, $second] = $this->ringWithTwoBouts();

        $first->update(['status' => 'running']);

        foreach (['judge-a', 'judge-b', 'judge-c'] as $judgeId) {
            SparringScore::create([
                'match_id' => $first->id,
                'judge_id' => $judgeId,
                'side' => 'red',
                'points' => 1,
                'round_type' => 'main',
            ]);
        }

        SparringScore::create([
            'match_id' => $first->id,
            'judge_id' => 'judge-d',
            'side' => 'blue',
            'points' => 1,
            'round_type' => 'main',
        ]);

        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('endMatch');
        $this->assertSame('ended', $first->fresh()->status);
        $this->assertDatabaseCount('match_results', 0);

        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('confirmResult');
        $this->assertSame('locked', $first->fresh()->status);
        $this->assertDatabaseHas('match_results', [
            'match_id' => $first->id,
            'winner_competitor_id' => $first->red_competitor_id,
            'method' => 'decision',
        ]);

        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('nextMatch');
        $this->assertSame($second->id, app(BoutControlService::class)->currentBout($ring)->id);
    }

    public function test_actions_on_a_missing_ring_return_an_error_toast_without_throwing(): void
    {
        $this->actingAs($this->createChef());

        Livewire::test(ChefRoomControl::class, ['ringId' => 999999])
            ->call('startMatch')
            ->assertDispatched('toast');

        $this->assertDatabaseCount('matches', 0);
    }
}
