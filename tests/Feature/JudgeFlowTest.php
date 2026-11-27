<?php

namespace Tests\Feature;

use App\Events\JudgeApproved;
use App\Events\JudgeRequestedJoin;
use App\Livewire\JudgeJoin;
use App\Livewire\JudgeSparringPanel;
use App\Models\Ring;
use App\Models\SparringScore;
use App\Services\JudgeRegistryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\Concerns\BuildsRingFixtures;
use Tests\TestCase;

class JudgeFlowTest extends TestCase
{
    use BuildsRingFixtures, RefreshDatabase;

    private function ringWithRunningBout(): array
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');

        $bouts[0]->update(['status' => 'running']);

        return [$ring, $bouts[0]];
    }

    private function approvedJudgeSession(Ring $ring, string $judgeId): void
    {
        $registry = app(JudgeRegistryService::class);
        $registry->register($ring, $judgeId, 'Judge One');
        $registry->approve($ring, $judgeId);

        session([
            'judge_id' => $judgeId,
            'judge_name' => 'Judge One',
            'ring_id' => $ring->id,
        ]);
    }

    public function test_an_invalid_pin_shows_an_error_toast_and_creates_no_request(): void
    {
        $this->ringWithRunningBout();

        Livewire::test(JudgeJoin::class)
            ->set('pin', '000000')
            ->set('judgeName', 'Judge One')
            ->call('join')
            ->assertDispatched('toast');

        $this->assertNull(session('judge_pending'));
    }

    public function test_a_valid_pin_registers_a_pending_request_and_broadcasts_it(): void
    {
        [$ring] = $this->ringWithRunningBout();

        Event::fake([JudgeRequestedJoin::class]);

        Livewire::test(JudgeJoin::class)
            ->set('pin', '123456')
            ->set('judgeName', 'Judge One')
            ->call('join');

        $pending = session('judge_pending');

        $this->assertSame($ring->id, $pending['ring_id']);
        $this->assertSame('pending', app(JudgeRegistryService::class)->statusOf($ring, $pending['id']));

        Event::assertDispatched(
            JudgeRequestedJoin::class,
            fn (JudgeRequestedJoin $event) => $event->judgeId === $pending['id']
        );
    }

    public function test_an_approved_request_saves_the_judge_session_and_redirects_to_the_panel(): void
    {
        [$ring] = $this->ringWithRunningBout();

        $test = Livewire::test(JudgeJoin::class)
            ->set('pin', '123456')
            ->set('judgeName', 'Judge One')
            ->call('join');

        $judgeId = session('judge_pending.id');

        app(JudgeRegistryService::class)->approve($ring, $judgeId);

        $test->call('checkDecision')
            ->assertRedirect(route('judge.panel', ['ringId' => $ring->id]));

        $this->assertSame($judgeId, session('judge_id'));
        $this->assertSame('Judge One', session('judge_name'));
        $this->assertSame($ring->id, session('ring_id'));
        $this->assertNull(session('judge_pending'));
    }

    public function test_a_rejected_request_clears_the_waiting_state_and_allows_a_new_pin_entry(): void
    {
        [$ring] = $this->ringWithRunningBout();

        $test = Livewire::test(JudgeJoin::class)
            ->set('pin', '123456')
            ->set('judgeName', 'Judge One')
            ->call('join');

        app(JudgeRegistryService::class)->reject($ring, session('judge_pending.id'));

        $test->call('checkDecision')
            ->assertDispatched('toast')
            ->assertSet('pendingJudgeId', null);

        $this->assertNull(session('judge_pending'));
    }

    public function test_a_score_can_be_recorded_and_undone_from_the_panel(): void
    {
        [$ring] = $this->ringWithRunningBout();

        $this->approvedJudgeSession($ring, 'judge-uuid-score');

        $panel = Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])
            ->call('score', 'red');

        $this->assertDatabaseHas('sparring_scores', [
            'judge_id' => 'judge-uuid-score',
            'side' => 'red',
            'points' => 1,
            'round_type' => 'main',
        ]);

        $panel->call('undoLast');

        $this->assertSame(0, SparringScore::query()->active()->count());
    }

    public function test_an_approval_is_kept_even_when_the_broadcast_fails(): void
    {
        [$ring] = $this->ringWithRunningBout();

        Event::listen(JudgeApproved::class, fn () => throw new \RuntimeException('Reverb unavailable'));

        $registry = app(JudgeRegistryService::class);
        $registry->register($ring, 'judge-uuid-broadcast', 'Judge Broadcast');

        $result = $registry->approve($ring, 'judge-uuid-broadcast');

        $this->assertTrue($result['ok']);
        $this->assertTrue($registry->isApproved($ring, 'judge-uuid-broadcast'));
    }

    public function test_scoring_is_refused_once_the_match_has_finished(): void
    {
        [$ring, $bout] = $this->ringWithRunningBout();

        $this->approvedJudgeSession($ring, 'judge-uuid-finished');

        $bout->update(['status' => 'locked']);

        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])
            ->call('score', 'blue', 1)
            ->assertDispatched('toast');

        $this->assertDatabaseCount('sparring_scores', 0);
    }
}
