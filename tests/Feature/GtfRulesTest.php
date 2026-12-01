<?php

namespace Tests\Feature;

use App\Livewire\ChefRoomControl;
use App\Models\Bout;
use App\Models\MatchAction;
use App\Models\PatternScore;
use App\Models\Ring;
use App\Models\SparringScore;
use App\Services\JudgeRegistryService;
use App\Services\JudgeScoringService;
use App\Services\LiveMatchBroadcaster;
use App\Services\PatternRankingService;
use App\Services\PatternScoringService;
use App\Services\ScoreboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Concerns\BuildsRingFixtures;
use Tests\TestCase;

class GtfRulesTest extends TestCase
{
    use BuildsRingFixtures, RefreshDatabase;

    public function test_a_tie_moves_to_golden_kick_and_only_the_chef_can_decide_it_with_a_reason(): void
    {
        $chef = $this->createChef();
        [$ring, $bouts] = $this->createRingWithBouts(1, null, $chef);
        $bout = $bouts[0];
        $bout->update(['status' => 'ended']);

        foreach (['judge-1' => 'red', 'judge-2' => 'red', 'judge-3' => 'blue', 'judge-4' => 'blue'] as $judge => $side) {
            SparringScore::create(['match_id' => $bout->id, 'judge_id' => $judge, 'side' => $side, 'points' => 1, 'round_type' => 'main']);
        }

        $this->actingAs($chef);
        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('confirmResult');

        $this->assertSame('awaiting_golden_kick', $bout->fresh()->status);
        $this->assertDatabaseCount('match_results', 0);

        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])->call('decideGoldenKick', 'blue', '   ');
        $this->assertSame('awaiting_golden_kick', $bout->fresh()->status);

        Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id])
            ->call('decideGoldenKick', 'blue', 'Golden kick scored to the head');

        $this->assertSame('locked', $bout->fresh()->status);
        $this->assertDatabaseHas('match_results', [
            'match_id' => $bout->id,
            'winner_competitor_id' => $bout->blue_competitor_id,
            'method' => 'golden_kick',
        ]);
        $this->assertDatabaseHas('match_actions', [
            'action' => 'golden_kick_decision',
            'actor_role' => 'chef',
            'reason' => 'Golden kick scored to the head',
        ]);
    }

    public function test_a_disqualification_needs_a_reason_and_awards_the_opponent_with_an_audit_record(): void
    {
        $chef = $this->createChef();
        [$ring, $bouts] = $this->createRingWithBouts(1, null, $chef);
        $bout = $bouts[0];
        $bout->update(['status' => 'running']);

        $this->actingAs($chef);
        $test = Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id]);

        $test->call('disqualify', 'red', 'no');
        $this->assertSame('running', $bout->fresh()->status);

        $test->call('disqualify', 'red', 'Repeated dangerous contact after a foul');

        $this->assertSame('locked', $bout->fresh()->status);
        $this->assertDatabaseHas('match_results', [
            'match_id' => $bout->id,
            'winner_competitor_id' => $bout->blue_competitor_id,
            'method' => 'disqualification',
        ]);
        $this->assertDatabaseHas('match_actions', [
            'action' => 'disqualification',
            'actor_role' => 'chef',
            'actor_id' => (string) $chef->id,
            'reason' => 'Repeated dangerous contact after a foul',
        ]);
    }

    public function test_three_warnings_deduct_one_point_from_the_red_side(): void
    {
        $chef = $this->createChef();
        [$ring, $bouts] = $this->createRingWithBouts(1, null, $chef);
        $bout = $bouts[0];
        $bout->update(['status' => 'running']);

        $this->actingAs($chef);
        $test = Livewire::test(ChefRoomControl::class, ['ringId' => $ring->id]);

        foreach (range(1, 3) as $warning) {
            $test->call('issueWarning', 'red', "Warning {$warning}");
            Cache::flush();
        }

        $this->assertSame(1, app(ScoreboardService::class)->penalties($bout->fresh())['red']);
        $this->assertSame(3, MatchAction::query()->where('action', 'warning')->count());
    }

    public function test_judge_actions_are_recorded_in_the_audit_log_with_the_judge_identity(): void
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');
        $bouts[0]->update(['status' => 'running']);
        $this->judgeSession($ring, 'judge-audit');

        app(JudgeScoringService::class)->score($ring, 'judge-audit', 'red');

        $this->assertDatabaseHas('match_actions', [
            'actor_role' => 'judge',
            'actor_id' => 'judge-audit',
            'action' => 'score',
            'match_id' => $bouts[0]->id,
        ]);
    }

    public function test_pattern_scores_must_be_on_the_allowed_list_and_one_per_judge(): void
    {
        [$ring, $bout] = $this->patternRing();
        $bout->update(['status' => 'running']);
        $this->judgeSession($ring, 'judge-p1');

        $patterns = app(PatternScoringService::class);

        $this->assertFalse($patterns->submit($ring, 'judge-p1', 9.4)['ok']);
        $this->assertTrue($patterns->submit($ring, 'judge-p1', 9.5)['ok']);
        $this->assertTrue($patterns->submit($ring, 'judge-p1', 8.0)['ok']);

        $this->assertSame(1, PatternScore::query()->count());
        $this->assertSame(8.0, $patterns->ownScore($bout->fresh(), 'judge-p1'));
    }

    public function test_pattern_judge_scores_stay_hidden_until_the_performance_is_locked(): void
    {
        [$ring, $bout] = $this->patternRing();
        $bout->update(['status' => 'ended']);

        PatternScore::create(['match_id' => $bout->id, 'judge_id' => 'judge-x', 'score' => 8.5]);

        $broadcaster = app(LiveMatchBroadcaster::class);

        $this->assertSame([], $broadcaster->snapshot($ring, $bout->fresh())['judge_scores']);
        $this->assertSame(1, $broadcaster->snapshot($ring, $bout->fresh())['pattern_scored_count']);

        $bout->update(['status' => 'locked']);

        $snapshot = $broadcaster->snapshot($ring, $bout->fresh());
        $this->assertSame([8.5], $snapshot['judge_scores']);
        $this->assertSame(8.5, $snapshot['final_score']);
        $this->assertStringNotContainsString('judge-x', json_encode($snapshot));
    }

    public function test_a_tie_inside_the_top_three_requires_a_playoff(): void
    {
        $chef = $this->createChef();
        [$ring, $bouts] = $this->createRingWithBouts(3, null, $chef);

        $totals = [9.0, 8.5, 8.5];

        foreach ($bouts as $index => $bout) {
            $this->makePattern($bout, $totals[$index]);
        }

        $ranking = app(PatternRankingService::class)->summary('Cadet Female · Pattern');

        $this->assertCount(3, $ranking['top']);
        $this->assertTrue($ranking['playoff']);

        PatternScore::query()->where('match_id', $bouts[2]->id)->update(['score' => 7.5]);

        $this->assertFalse(app(PatternRankingService::class)->summary('Cadet Female · Pattern')['playoff']);
    }

    public function test_a_tie_for_third_place_requires_a_playoff(): void
    {
        [, $bouts] = $this->createRingWithBouts(5);

        foreach ([9.5, 9.0, 8.5, 8.5, 8.0] as $index => $score) {
            $this->makePattern($bouts[$index], $score);
        }

        $this->assertTrue(app(PatternRankingService::class)->summary('Cadet Female · Pattern')['playoff']);

        PatternScore::query()->where('match_id', $bouts[3]->id)->update(['score' => 8.0]);

        $this->assertFalse(app(PatternRankingService::class)->summary('Cadet Female · Pattern')['playoff']);
    }

    public function test_a_judge_of_one_ring_cannot_score_on_another_ring(): void
    {
        [$ringA, $boutsA] = $this->createRingWithBouts(1, '111111');
        [$ringB, $boutsB] = $this->createRingWithBouts(1, '222222');
        $boutsA[0]->update(['status' => 'running']);
        $boutsB[0]->update(['status' => 'running']);

        $this->judgeSession($ringA, 'judge-a-only');

        $this->assertFalse(app(JudgeScoringService::class)->score($ringB, 'judge-a-only', 'red')['ok']);
        $this->assertSame(0, SparringScore::query()->where('match_id', $boutsB[0]->id)->count());
    }

    public function test_pattern_and_sparring_pages_render_for_their_own_ring(): void
    {
        $chef = $this->createChef();
        [$sparringRing] = $this->createRingWithBouts(1, '123456', $chef);
        [$patternRing, $patternBouts] = $this->createRingWithBouts(1, '654321', $chef);
        $patternBouts[0]->update(['rule_key' => 'pattern_gtf', 'blue_competitor_id' => null, 'category_label' => 'Cadet Female · Pattern']);

        $this->actingAs($chef)
            ->get(route('chef.ring', ['ringId' => $patternRing->id]))
            ->assertOk()
            ->assertSee('Final score', false)
            ->assertSee('Pattern', false);

        $this->actingAs($chef)
            ->get(route('chef.ring', ['ringId' => $sparringRing->id]))
            ->assertOk()
            ->assertSee('Judge Contribution', false);

        $this->get(route('display.ring', ['ringId' => $patternRing->id]))
            ->assertOk()
            ->assertSee('pattern_final', false);
    }

    /** @return array{0: Ring, 1: Bout} */
    private function patternRing(): array
    {
        [$ring, $bouts] = $this->createRingWithBouts(1, '123456');
        $bout = $bouts[0];
        $bout->update([
            'rule_key' => 'pattern_gtf',
            'blue_competitor_id' => null,
            'category_label' => 'Cadet Female · Pattern',
        ]);

        return [$ring, $bout->fresh()];
    }

    private function makePattern(Bout $bout, float $total): void
    {
        $bout->update([
            'rule_key' => 'pattern_gtf',
            'blue_competitor_id' => null,
            'category_label' => 'Cadet Female · Pattern',
            'status' => 'locked',
        ]);

        PatternScore::create(['match_id' => $bout->id, 'judge_id' => 'judge-a', 'score' => $total]);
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
