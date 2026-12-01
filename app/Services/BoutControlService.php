<?php

namespace App\Services;

use App\Enums\BoutStatus;
use App\Models\Bout;
use App\Models\BracketMatch;
use App\Models\MatchResult;
use App\Models\PatternScore;
use App\Models\Ring;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * 比赛工作流（GTF）：pending -> running <-> paused -> ended -> locked。
 * 平局（无多数）进入 awaiting_golden_kick，由 Chef 裁定。Chef 的裁决（KO、取消资格、覆盖判定）必须填写理由。
 * 所有动作写入 match_actions，并在事务提交后发送比分快照。
 */
class BoutControlService
{
    private const MIN_REASON_LENGTH = 3;

    public function __construct(
        private readonly SparringResultService $results,
        private readonly MatchTimerService $timer,
        private readonly CompetitionRules $rules,
        private readonly LiveMatchBroadcaster $live,
        private readonly MatchActionLogger $audit,
        private readonly BracketService $brackets,
    ) {}

    public function currentBout(Ring $ring): ?Bout
    {
        $bout = null;

        if ($ring->current_bout_id) {
            $bout = $this->ringBouts($ring)->whereKey($ring->current_bout_id)->first();
        }

        if (! $bout) {
            $bout = $this->ringBouts($ring)
                ->where('status', '!=', BoutStatus::Locked->value)
                ->orderBy('sequence_no')
                ->first()
                ?? $this->ringBouts($ring)->orderByDesc('sequence_no')->first();

            $this->rememberCurrent($ring, $bout?->id);
        }

        return $bout?->load(['redCompetitor', 'blueCompetitor']);
    }

    public function startMatch(Ring $ring): array
    {
        return $this->transition($ring, function (Bout $bout) use ($ring) {
            if ($bout->status !== BoutStatus::Pending->value) {
                return $this->outcome(false, "Match cannot be started while it is {$bout->status}.");
            }

            $bout->status = BoutStatus::Running->value;
            $bout->save();

            if ($this->rules->isSparring($bout)) {
                $this->timer->start($bout);
            }

            $this->audit->chef($ring, $bout, 'start_match');

            return $this->outcome(true, 'Match started.', true);
        });
    }

    public function pauseMatch(Ring $ring): array
    {
        return $this->transition($ring, function (Bout $bout) use ($ring) {
            if ($bout->status !== BoutStatus::Running->value) {
                return $this->outcome(false, "Match cannot be paused while it is {$bout->status}.");
            }

            $bout->status = BoutStatus::Paused->value;
            $bout->save();

            if ($this->rules->isSparring($bout)) {
                $this->timer->pause($bout);
            }

            $this->audit->chef($ring, $bout, 'pause_match');

            return $this->outcome(true, 'Match paused.', true);
        });
    }

    public function resumeMatch(Ring $ring): array
    {
        return $this->transition($ring, function (Bout $bout) use ($ring) {
            if ($bout->status !== BoutStatus::Paused->value) {
                return $this->outcome(false, "Match cannot be resumed while it is {$bout->status}.");
            }

            $bout->status = BoutStatus::Running->value;
            $bout->save();

            if ($this->rules->isSparring($bout)) {
                $this->timer->resume($bout);
            }

            $this->audit->chef($ring, $bout, 'resume_match');

            return $this->outcome(true, 'Match resumed.', true);
        });
    }

    /** Finish Match：停止计时并进入 ended，裁判可补最后分数，直到 Chef 确认结果。 */
    public function endMatch(Ring $ring): array
    {
        return $this->transition($ring, function (Bout $bout) use ($ring) {
            if (! BoutStatus::from($bout->status)->isLive()) {
                return $this->outcome(false, "Match cannot be finished while it is {$bout->status}.");
            }

            if ($this->rules->isSparring($bout)) {
                $this->timer->pause($bout);
            }

            $bout->status = BoutStatus::Ended->value;
            $bout->save();

            $this->audit->chef($ring, $bout, 'finish_match');

            return $this->outcome(true, 'Match finished. Judges may add final points until the result is confirmed.', true);
        });
    }

    /**
     * Confirm Result：
     * - Sparring：多数决 decided -> locked；平局 -> awaiting_golden_kick。
     * - Pattern：锁定本次表演成绩，名次由 PatternRankingService 计算。
     */
    public function confirmResult(Ring $ring): array
    {
        return $this->transition($ring, function (Bout $bout) use ($ring) {
            if ($bout->status !== BoutStatus::Ended->value) {
                return $this->outcome(false, 'Result can only be confirmed after the match has ended.');
            }

            if ($this->rules->isPattern($bout)) {
                if (PatternScore::query()->where('match_id', $bout->id)->count() !== $this->rules->judgeCount($bout)) {
                    return $this->outcome(false, 'All required judges must submit a score before this performance can be locked.');
                }

                MatchResult::query()->firstOrCreate(
                    ['match_id' => $bout->id],
                    ['winner_competitor_id' => null, 'method' => 'decision'],
                );

                return $this->lock($ring, $bout, 'Performance locked. Check the category ranking.', 'confirm_result');
            }

            $result = $this->results->finalize($bout);
            $bout->refresh();

            if ($result['result'] === 'decided') {
                return $this->lock($ring, $bout, 'Result confirmed by majority decision. Match locked.', 'confirm_result', [
                    'votes' => $result['votes'],
                ]);
            }

            $bout->status = BoutStatus::AwaitingGoldenKick->value;
            $bout->save();

            $this->audit->chef($ring, $bout, 'tie_golden_kick_required', null, ['votes' => $result['votes']]);

            return $this->outcome(true, 'Votes are tied. Chef must decide the Golden Kick.', true);
        });
    }

    /** Golden Kick（平局）由 Chef 裁定胜方，必须填写理由。 */
    public function decideGoldenKick(Ring $ring, string $side, string $reason): array
    {
        return $this->decideWinner($ring, $side, $reason, 'golden_kick', ['awaiting_golden_kick'], 'golden_kick_decision');
    }

    /** Chef 覆盖判定（如 KO、裁判错误），必须填写理由。 */
    public function overrideWinner(Ring $ring, string $side, string $reason): array
    {
        return $this->decideWinner($ring, $side, $reason, 'chef_override', ['running', 'paused', 'ended', 'awaiting_golden_kick'], 'chef_override');
    }

    /** 取消资格（严重犯规），由 Chef 判定。对方获胜，必须填写理由。 */
    public function disqualify(Ring $ring, string $side, string $reason): array
    {
        $winner = $side === 'red' ? 'blue' : 'red';

        return $this->decideWinner($ring, $winner, $reason, 'disqualification', ['running', 'paused', 'ended', 'awaiting_golden_kick'], 'disqualification', [
            'disqualified' => $side,
        ]);
    }

    public function nextRound(Ring $ring): array
    {
        return $this->transition($ring, function (Bout $bout) use ($ring) {
            if (! BoutStatus::from($bout->status)->isLive() || ! $this->rules->isSparring($bout)) {
                return $this->outcome(false, 'Rounds can only change during a live sparring match.');
            }

            if (! $this->timer->nextRound($bout)) {
                return $this->outcome(false, 'No more rounds in this match.');
            }

            $bout->status = BoutStatus::Running->value;
            $bout->save();

            $this->audit->chef($ring, $bout, 'next_round', null, ['round' => $bout->round_number]);

            return $this->outcome(true, "Round {$bout->round_number} started.", true);
        });
    }

    /** Next Match：切换到下一场待赛比赛。当前比赛必须已锁定，或尚未开始（跳过）。 */
    public function nextMatch(Ring $ring): array
    {
        $current = $this->currentBout($ring);

        if (! $current) {
            return $this->outcome(false, 'No match is scheduled for this ring.');
        }

        if (! in_array($current->status, [BoutStatus::Pending->value, BoutStatus::Locked->value], true)) {
            return $this->outcome(false, 'Finish and confirm the current match before moving on.');
        }

        $next = $this->nextPendingBout($ring, $current);

        if (! $next) {
            return $this->outcome(false, 'There is no next pending match.');
        }

        $this->rememberCurrent($ring, $next->id);
        $this->audit->chef($ring, $next, 'next_match', null, ['from' => $current->id]);
        $this->live->publish($ring, $next);

        return $this->outcome(true, "Switched to match #{$next->sequence_no}.");
    }

    private function decideWinner(
        Ring $ring,
        string $side,
        string $reason,
        string $method,
        array $allowedStatuses,
        string $action,
        array $payload = [],
    ): array {
        if (! in_array($side, ['red', 'blue'], true)) {
            return $this->outcome(false, 'Choose the red or blue side.');
        }

        if (mb_strlen(trim($reason)) < self::MIN_REASON_LENGTH) {
            return $this->outcome(false, 'A reason is required for this decision.');
        }

        return $this->transition($ring, function (Bout $bout) use ($ring, $side, $reason, $method, $allowedStatuses, $action, $payload) {
            if (! in_array($bout->status, $allowedStatuses, true)) {
                return $this->outcome(false, "This decision is not available while the match is {$bout->status}.");
            }

            if (MatchResult::query()->where('match_id', $bout->id)->whereNull('reverted_at')->exists()) {
                return $this->outcome(false, 'A result is already recorded for this match.');
            }

            if ($this->rules->isPattern($bout)) {
                return $this->outcome(false, 'Winner decisions do not apply to pattern performances.');
            }

            MatchResult::create([
                'match_id' => $bout->id,
                'winner_competitor_id' => $side === 'red' ? $bout->red_competitor_id : $bout->blue_competitor_id,
                'method' => $method,
                'decided_by' => null,
            ]);

            $this->audit->chef($ring, $bout, $action, trim($reason), ['winner' => $side] + $payload);

            return $this->lock($ring, $bout, 'Winner decided. Match locked.', null, [], changed: true);
        });
    }

    private function lock(Ring $ring, Bout $bout, string $message, ?string $action = null, array $payload = [], bool $changed = true): array
    {
        if ($bout->bracket_match_id) {
            $match = BracketMatch::query()->findOrFail($bout->bracket_match_id);
            $winnerId = $bout->result()->firstOrFail()->winner_competitor_id;
            $winnerEntryId = match ($winnerId) {
                $bout->red_competitor_id => $match->red_entry_id,
                $bout->blue_competitor_id => $match->blue_entry_id,
                default => throw new \LogicException('The match result does not identify a participant.'),
            };
            $this->brackets->advance($match, $winnerEntryId);
        }

        $bout->status = BoutStatus::Locked->value;
        $bout->locked_at = now();
        $bout->save();

        if ($action) {
            $this->audit->chef($ring, $bout, $action, null, $payload);
        }

        return $this->outcome(true, $message, $changed);
    }

    /**
     * 在行锁内执行状态规则；事务提交后再发送快照，避免其他端读到未提交的状态。
     */
    private function transition(Ring $ring, Closure $rule): array
    {
        $current = $this->currentBout($ring);

        if (! $current) {
            return $this->outcome(false, 'No match is scheduled for this ring.');
        }

        [$outcome, $bout] = DB::transaction(function () use ($current, $rule) {
            $locked = Bout::query()->whereKey($current->id)->lockForUpdate()->first();

            if (! $locked) {
                return [$this->outcome(false, 'Match no longer exists.'), null];
            }

            $result = $rule($locked);
            $locked->refresh();

            return [$result, $locked];
        });

        if ($outcome['changed'] && $bout) {
            $this->live->publish($ring, $bout);
        }

        return Arr::except($outcome, ['changed']);
    }

    private function nextPendingBout(Ring $ring, Bout $after): ?Bout
    {
        return $this->ringBouts($ring)
            ->where('sequence_no', '>', $after->sequence_no)
            ->where('status', BoutStatus::Pending->value)
            ->orderBy('sequence_no')
            ->first()
            ?? $this->ringBouts($ring)
                ->whereKeyNot($after->id)
                ->where('status', BoutStatus::Pending->value)
                ->orderBy('sequence_no')
                ->first();
    }

    private function ringBouts(Ring $ring): Builder
    {
        return Bout::query()->where('ring_id', $ring->id);
    }

    private function rememberCurrent(Ring $ring, ?int $boutId): void
    {
        if ($ring->current_bout_id === $boutId) {
            return;
        }

        $ring->current_bout_id = $boutId;
        $ring->save();
    }

    private function outcome(bool $ok, string $message, bool $changed = false): array
    {
        return ['ok' => $ok, 'message' => $message, 'changed' => $changed];
    }
}
