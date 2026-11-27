<?php

namespace App\Services;

use App\Models\Bout;
use App\Models\Ring;
use App\Models\SparringScore;
use App\Models\Violation;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sparring 打分服务（GTF）。
 *
 * 裁判（UUID）：只能为红方或蓝方 +1，比赛 running 时可加分，ended 时可补最后分数。
 * Chef（chef:{userId}）：记录警告、犯规。平局的 Golden Kick 与取消资格由 BoutControlService 裁定。
 * 每个成功动作都在同一事务中写入 match_actions，并在提交后发送比分快照。
 */
class JudgeScoringService
{
    private const DUPLICATE_WINDOW_SECONDS = 1;

    private const CHEF_PREFIX = 'chef:';

    public function __construct(
        private readonly BoutControlService $bouts,
        private readonly JudgeRegistryService $judges,
        private readonly LiveMatchBroadcaster $live,
        private readonly CompetitionRules $rules,
        private readonly MatchActionLogger $audit,
    ) {}

    public function score(Ring $ring, string $judgeId, string $side, int $points = 1): array
    {
        if (! $this->isValidSide($side) || $points !== 1) {
            return $this->outcome(false, 'Judges can only add 1 point.');
        }

        return $this->record($ring, $judgeId, "score:{$side}", ['running', 'ended'], function (Bout $bout) use ($ring, $judgeId, $side) {
            $score = SparringScore::create([
                'match_id' => $bout->id,
                'judge_id' => $judgeId,
                'side' => $side,
                'points' => 1,
                'round_type' => $bout->round_type,
            ]);

            $this->audit->record($ring, $bout, 'judge', $judgeId, null, 'score', null, ['side' => $side, 'score_id' => $score->id]);

            return $this->outcome(true, ucfirst($side).' +1 recorded.');
        });
    }

    /** 撤销本裁判在当前比赛中最近一次加分（只影响该裁判自己的记录）。 */
    public function undoLast(Ring $ring, string $judgeId): array
    {
        return $this->record($ring, $judgeId, 'undo', ['running', 'ended'], function (Bout $bout) use ($ring, $judgeId) {
            $score = SparringScore::query()
                ->active()
                ->where('match_id', $bout->id)
                ->where('judge_id', $judgeId)
                ->orderByDesc('id')
                ->first();

            if (! $score) {
                return $this->outcome(false, 'Nothing to undo.');
            }

            // reverted_by 为 unsignedBigInteger，无法保存裁判 UUID，因此留空；审计表保留操作者
            $score->update(['reverted_at' => now(), 'reverted_by' => null]);

            $this->audit->record($ring, $bout, 'judge', $judgeId, null, 'undo_score', null, ['score_id' => $score->id, 'side' => $score->side]);

            return $this->outcome(true, 'Last point undone.');
        });
    }

    public function warn(Ring $ring, string $recorderId, string $side, ?string $reason = null): array
    {
        return $this->penalty($ring, $recorderId, $side, 'warning', $reason);
    }

    public function foul(Ring $ring, string $recorderId, string $side, ?string $reason = null): array
    {
        return $this->penalty($ring, $recorderId, $side, 'foul', $reason);
    }

    private function penalty(Ring $ring, string $recorderId, string $side, string $type, ?string $reason): array
    {
        if (! $this->isValidSide($side) || ! $this->isChefRecorder($recorderId)) {
            return $this->outcome(false, 'Only the Chef can record warnings and fouls.');
        }

        return $this->record($ring, $recorderId, "{$type}:{$side}", ['running', 'paused'], function (Bout $bout) use ($ring, $recorderId, $side, $type, $reason) {
            $violation = Violation::create([
                'match_id' => $bout->id,
                'side' => $side,
                'type' => $type,
                'recorded_by' => $recorderId,
            ]);

            $this->audit->chef($ring, $bout, $type, $reason, ['side' => $side, 'violation_id' => $violation->id]);

            return $this->outcome(true, ucfirst($side).' '.ucfirst($type).' recorded.');
        });
    }

    /**
     * 统一校验：身份、比赛存在、状态允许、去重窗口；在行锁内执行，提交后广播快照。
     */
    private function record(Ring $ring, string $actorId, string $actionKey, array $allowedStatuses, Closure $action): array
    {
        if (! $this->isChefRecorder($actorId) && ! $this->judges->isApproved($ring, $actorId)) {
            return $this->outcome(false, 'Judge is not approved for this ring.');
        }

        $current = $this->bouts->currentBout($ring);

        if (! $current) {
            return $this->outcome(false, 'No match is scheduled.');
        }

        [$outcome, $bout] = DB::transaction(function () use ($current, $actorId, $actionKey, $allowedStatuses, $action) {
            $bout = Bout::query()->whereKey($current->id)->lockForUpdate()->first();

            if (! $bout) {
                return [$this->outcome(false, 'Match no longer exists.'), null];
            }

            if (! in_array($bout->status, $allowedStatuses, true)) {
                return [$this->outcome(false, "Match is {$bout->status}."), null];
            }

            if (! $this->rules->isSparring($bout)) {
                return [$this->outcome(false, 'This match is not a sparring match.'), null];
            }

            $duplicateKey = "action:{$bout->id}:{$actorId}:{$actionKey}";

            if (! Cache::add($duplicateKey, true, now()->addSeconds(self::DUPLICATE_WINDOW_SECONDS))) {
                return [$this->outcome(false, 'That action was just recorded. Please wait a moment.'), null];
            }

            $result = $action($bout);

            return [$result, $result['ok'] ? $bout : null];
        });

        if ($bout) {
            $this->live->publish($ring, $bout);
        }

        return $outcome;
    }

    private function isChefRecorder(string $id): bool
    {
        return str_starts_with($id, self::CHEF_PREFIX);
    }

    private function isValidSide(string $side): bool
    {
        return in_array($side, ['red', 'blue'], true);
    }

    private function outcome(bool $ok, string $message): array
    {
        return ['ok' => $ok, 'message' => $message];
    }
}
