<?php

namespace Tests\Feature;

use App\Events\ScoreUpdated;
use App\Livewire\ChefRoomControl;
use App\Livewire\JudgeJoin;
use App\Livewire\JudgeSparringPanel;
use App\Models\Ring;
use App\Models\SparringScore;
use App\Services\JudgeRegistryService;
use App\Services\JudgeScoringService;
use App\Services\LiveMatchBroadcaster;
use App\Services\MatchTimerService;
use App\Services\RingChannelAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\Concerns\BuildsRingFixtures;
use Tests\TestCase;

class CompetitionWorkflowTest extends TestCase
{
    use BuildsRingFixtures, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_a_rejected_judge_is_returned_to_the_pin_entry_state(): void
    {
        [$ring] = $this->createRingWithBouts(1, '123456');
        $registry = app(JudgeRegistryService::class);

        $test = Livewire::test(JudgeJoin::class)->set('pin', '123456')->set('judgeName', 'Judge R')->call('join');
        $judgeId = session('judge_pending.id');

        $registry->reject($ring, $judgeId);

        $test->call('checkDecision')
            ->assertDispatched('toast')
            ->assertSet('pendingJudgeId', null);

        $this->assertNull(session('judge_pending'));
    }

    public function test_judge_points_are_published_in_a_live_snapshot_with_the_required_fields(): void
    {
        Event::fake([ScoreUpdated::class]);

        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');
        $bouts[0]->update(['status' => 'running']);
        $this->judgeSession($ring, 'judge-live');

        Livewire::test(JudgeSparringPanel::class, ['ringId' => $ring->id])->call('score', 'red');

        Event::assertDispatched(ScoreUpdated::class, function (ScoreUpdated $event) use ($ring, $bouts) {
            return $event->ringId === $ring->id
                && $event->payload['ring_id'] === $ring->id
                && $event->payload['bout_id'] === $bouts[0]->id
                && $event->payload['red_score'] === 1
                && $event->payload['blue_score'] === 0
                && isset($event->payload['timestamp']);
        });
    }

    public function test_the_live_channel_is_public_and_the_snapshot_hides_individual_judges(): void
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');
        $bouts[0]->update(['status' => 'running']);
        $this->judgeSession($ring, 'judge-secret');

        app(JudgeScoringService::class)->score($ring, 'judge-secret', 'red');

        $snapshot = app(LiveMatchBroadcaster::class)->snapshot($ring, $bouts[0]->fresh());

        $this->assertArrayNotHasKey('judge-secret', $snapshot);
        $this->assertStringNotContainsString('judge-secret', json_encode($snapshot));
        $this->assertSame(1, $snapshot['red_score']);
    }

    public function test_judges_cannot_award_two_points_or_issue_penalties(): void
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');
        $bouts[0]->update(['status' => 'running']);
        $this->judgeSession($ring, 'judge-limited');

        $scoring = app(JudgeScoringService::class);

        $this->assertFalse($scoring->score($ring, 'judge-limited', 'red', 2)['ok']);
        $this->assertFalse($scoring->foul($ring, 'judge-limited', 'red')['ok']);
        $this->assertFalse($scoring->warn($ring, 'judge-limited', 'red')['ok']);
        $this->assertSame(0, SparringScore::query()->count());
    }

    public function test_judges_cannot_score_before_the_match_starts(): void
    {
        [$ring] = $this->createRingWithBouts(1, '123456');
        $this->judgeSession($ring, 'judge-early');

        $result = app(JudgeScoringService::class)->score($ring, 'judge-early', 'red');

        $this->assertFalse($result['ok']);
        $this->assertSame('Match is pending.', $result['message']);
    }

    public function test_the_timer_survives_pause_resume_and_page_refresh(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-27 10:00:00'));

        [$ring, $bouts] = $this->createRingWithBouts(1, null);
        $timer = app(MatchTimerService::class);
        $bout = $bouts[0];

        $timer->start($bout);
        $this->assertSame(90, $timer->remainingSeconds($bout->fresh()));

        Carbon::setTestNow(Carbon::parse('2026-11-27 10:00:30'));
        $timer->pause($bout->fresh());
        $this->assertSame(60, $timer->remainingSeconds($bout->fresh()));

        // 暂停期间时间不流逝，模拟页面刷新（重新从数据库读取）
        Carbon::setTestNow(Carbon::parse('2026-11-27 10:02:00'));
        $this->assertSame(60, $timer->remainingSeconds($bout->fresh()));

        $timer->resume($bout->fresh());
        Carbon::setTestNow(Carbon::parse('2026-11-27 10:02:10'));
        $this->assertSame(50, $timer->remainingSeconds($bout->fresh()));
    }

    public function test_gtf_sparring_is_a_single_round_so_next_round_is_refused(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-27 10:00:00'));

        [$ring, $bouts] = $this->createRingWithBouts(1, null);
        $timer = app(MatchTimerService::class);
        $bout = $bouts[0];
        $timer->start($bout);

        $this->assertFalse($timer->nextRound($bout->fresh()));
        $this->assertSame(1, (int) $bout->fresh()->round_number);
    }

    public function test_the_public_display_page_shows_the_current_match_without_login(): void
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, null);
        $bouts[0]->update(['status' => 'running', 'category_label' => 'Taekwondo · Sparring']);

        $this->get(route('display.ring', ['ringId' => $ring->id]))
            ->assertOk()
            ->assertSee('Red Fighter', false)
            ->assertSee('Taekwondo · Sparring', false);

        $this->getJson(route('display.ring.state', ['ringId' => $ring->id]))
            ->assertOk()
            ->assertJsonPath('status', 'running')
            ->assertJsonPath('red_score', 0);
    }

    public function test_the_display_state_reflects_scores_from_the_database(): void
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');
        $bouts[0]->update(['status' => 'running']);
        $this->judgeSession($ring, 'judge-tv');

        Cache::flush();
        app(JudgeScoringService::class)->score($ring, 'judge-tv', 'blue');

        $this->getJson(route('display.ring.state', ['ringId' => $ring->id]))
            ->assertJsonPath('blue_score', 1)
            ->assertJsonPath('red_score', 0);
    }

    public function test_the_ring_channel_is_limited_to_its_own_chef_and_judges(): void
    {
        $chef = $this->createChef();
        [$ringA] = $this->createRingWithBouts(1, '111111', $chef);
        [$ringB] = $this->createRingWithBouts(1, '222222', $this->createChef('other@test.local'));

        session(['judge_pending' => ['id' => 'judge-x', 'name' => 'Judge X', 'ring_id' => $ringA->id]]);

        $access = app(RingChannelAccess::class);

        $this->assertTrue($access->canSubscribe($ringA->id, null));
        $this->assertFalse($access->canSubscribe($ringB->id, null));
        $this->assertFalse($access->canSubscribe($ringA->id, $this->createChef('stranger@test.local')));
        $this->assertTrue($access->canSubscribe($ringA->id, $chef));
        $this->assertFalse($access->canSubscribe($ringB->id, $chef));
    }

    public function test_the_chef_room_shows_the_live_scoreboard_and_judge_breakdown(): void
    {
        $chef = $this->createChef();
        [$ring, $bouts] = $this->createRingWithBouts(1, null, $chef);
        $bouts[0]->update(['status' => 'running']);

        $this->judgeSession($ring, 'judge-view');
        app(JudgeScoringService::class)->score($ring, 'judge-view', 'red');

        $this->actingAs($chef);

        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])
            ->assertSee('Judge 1')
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
