<?php

namespace Tests\Feature;

use App\Events\JudgeApproved;
use App\Events\JudgeRequestedJoin;
use App\Events\ScoreUpdated;
use App\Livewire\ChefRoomControl;
use App\Livewire\JudgeJoin;
use App\Livewire\JudgeSparringPanel;
use App\Models\MatchResult;
use App\Models\Ring;
use App\Models\SparringScore;
use App\Models\User;
use App\Models\Violation;
use App\Services\BoutControlService;
use App\Services\JudgeScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\Concerns\BuildsRingFixtures;
use Tests\TestCase;

class MatchFlowIntegrationTest extends TestCase
{
    use BuildsRingFixtures, RefreshDatabase;

    public function test_a_full_match_runs_end_to_end_between_the_chef_and_four_judges(): void
    {
        Event::fake([ScoreUpdated::class, JudgeApproved::class, JudgeRequestedJoin::class]);

        $chef = $this->createChef();
        [$ring, $bouts] = $this->createRingWithBouts(2, null, $chef);
        [$first, $second] = $bouts;

        $this->actAsChef($chef);
        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('generatePin');
        $pin = $ring->fresh()->current_pin;

        $judgeIds = [];

        foreach (['Judge A', 'Judge B', 'Judge C', 'Judge D'] as $name) {
            $this->actAsGuest();
            $join = Livewire::test(JudgeJoin::class)->set('pin', $pin)->set('judgeName', $name)->call('join');
            $judgeId = session('judge_pending.id');

            $this->actAsChef($chef);
            Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('approveJudge', $judgeId);

            $this->actAsGuest();
            $join->call('checkDecision')->assertRedirect(route('judge.panel', ['ringId' => $ring->id]));

            $judgeIds[$name] = $judgeId;
        }

        Event::assertDispatched(JudgeRequestedJoin::class, 4);
        Event::assertDispatched(JudgeApproved::class, 4);

        // 开赛前裁判不能加分
        $this->actAsJudge($ring, $judgeIds['Judge A'], 'Judge A');
        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])->call('score', 'red')->assertDispatched('toast');
        $this->assertSame(0, SparringScore::query()->count());

        $this->actAsChef($chef);
        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('startMatch');
        $this->assertSame('running', $first->fresh()->status);
        $this->assertLastSnapshot($first->id, 'running');

        $this->scoreAs($ring, $judgeIds['Judge A'], 'Judge A', 'red');
        $this->scoreAs($ring, $judgeIds['Judge B'], 'Judge B', 'red');
        $this->scoreAs($ring, $judgeIds['Judge C'], 'Judge C', 'red');
        $this->scoreAs($ring, $judgeIds['Judge D'], 'Judge D', 'blue');

        // Chef 判罚：蓝方一次犯规，红方一次警告（不扣分）
        $this->actAsChef($chef);
        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])
            ->call('issueFoul', 'blue')
            ->call('issueWarning', 'red');
        Cache::flush();
        $this->assertSame(1, Violation::query()->where('side', 'blue')->where('type', 'foul')->count());

        // 暂停后裁判无法加分
        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('pauseMatch');
        $this->actAsJudge($ring, $judgeIds['Judge A'], 'Judge A');
        $before = SparringScore::query()->count();
        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])
            ->call('score', 'red')
            ->assertDispatched('toast');
        $this->assertSame($before, SparringScore::query()->count());

        $this->actAsChef($chef);
        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('resumeMatch');

        // Finish Match：进入 ended，裁判可以补最后分数
        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('endMatch');
        $this->assertSame('ended', $first->fresh()->status);
        $this->assertLastSnapshot($first->id, 'ended');

        $this->actAsJudge($ring, $judgeIds['Judge B'], 'Judge B');
        Cache::flush();
        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])->call('score', 'red');
        $this->assertSame($before + 1, SparringScore::query()->count());

        // ended 状态下裁判不能警告、犯规或给黄金分
        $scoring = app(JudgeScoringService::class);
        $this->assertFalse($scoring->warn($ring, $judgeIds['Judge B'], 'red')['ok']);

        // Confirm Result：判定并锁定
        $this->actAsChef($chef);
        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('confirmResult');

        $this->assertSame('locked', $first->fresh()->status);
        $this->assertNotNull($first->fresh()->locked_at);
        $this->assertDatabaseHas('match_results', [
            'match_id' => $first->id,
            'winner_competitor_id' => $first->red_competitor_id,
            'method' => 'decision',
        ]);
        $this->assertSame(1, MatchResult::query()->count());
        $this->assertLastSnapshot($first->id, 'locked');

        // 锁定后所有修改都被禁止
        $this->actAsJudge($ring, $judgeIds['Judge C'], 'Judge C');
        $locked = SparringScore::query()->count();
        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])->call('score', 'blue');
        $this->assertSame($locked, SparringScore::query()->count());

        // 切换下一场
        $this->actAsChef($chef);
        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('nextMatch');
        $this->assertSame($second->id, app(BoutControlService::class)->currentBout($ring->fresh())->id);
        $this->assertLastSnapshot($second->id, 'pending');
    }

    private function scoreAs(Ring $ring, string $judgeId, string $name, string $side): void
    {
        $this->actAsJudge($ring, $judgeId, $name);
        Cache::flush();
        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])->call('score', $side);
    }

    private function assertLastSnapshot(int $boutId, string $status): void
    {
        Event::assertDispatched(
            ScoreUpdated::class,
            fn (ScoreUpdated $event) => $event->payload['bout_id'] === $boutId && $event->payload['status'] === $status
        );
    }

    private function actAsChef(User $chef): void
    {
        $this->actingAs($chef);
    }

    private function actAsGuest(): void
    {
        Auth::guard()->logout();
        session()->flush();
    }

    private function actAsJudge(Ring $ring, string $judgeId, string $name = 'Judge'): void
    {
        $this->actAsGuest();
        session(['judge_id' => $judgeId, 'judge_name' => $name, 'ring_id' => $ring->id]);
    }
}
