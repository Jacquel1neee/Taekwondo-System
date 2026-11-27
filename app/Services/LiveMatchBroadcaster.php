<?php

namespace App\Services;

use App\Events\ScoreUpdated;
use App\Models\Bout;
use App\Models\PatternScore;
use App\Models\Ring;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * 构建比赛快照并通过公开实时频道发送（Display、Chef、裁判页面共用）。
 * 快照不包含任何能识别单个裁判的信息。Pattern 的单个裁判分数仅在锁定后公开，并按提交顺序匿名排列。
 */
class LiveMatchBroadcaster
{
    public function __construct(
        private readonly ScoreboardService $scoreboard,
        private readonly MatchTimerService $timer,
        private readonly CompetitionRules $rules,
    ) {}

    public function snapshot(Ring $ring, Bout $bout): array
    {
        $bout->loadMissing(['redCompetitor', 'blueCompetitor']);

        $red = $bout->redCompetitor;
        $blue = $bout->blueCompetitor;

        $base = [
            'ring_id' => $ring->id,
            'bout_id' => $bout->id,
            'sequence_no' => $bout->sequence_no,
            'status' => $bout->status,
            'round_type' => $bout->round_type,
            'rule_key' => $this->rules->ruleKey($bout),
            'discipline' => $this->rules->discipline($bout),
            'category' => $bout->category_label,
            'gender' => $red?->gender,
            'belt' => $red?->belt,
            'age_group' => $this->ageGroup($red?->dob),
            'red_name' => $red?->name,
            'blue_name' => $blue?->name,
            'timestamp' => now()->toIso8601String(),
        ];

        return $this->rules->isPattern($bout)
            ? $base + $this->patternFields($bout)
            : $base + $this->sparringFields($bout);
    }

    public function publish(Ring $ring, Bout $bout): void
    {
        $payload = $this->snapshot($ring, $bout);

        try {
            broadcast(new ScoreUpdated($ring->id, $payload));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function sparringFields(Bout $bout): array
    {
        $scores = $this->scoreboard->scores($bout);
        $penalties = $this->scoreboard->penalties($bout);

        return [
            'round_number' => (int) $bout->round_number,
            'round_count' => $this->timer->roundCount($bout),
            'round_seconds' => $this->timer->roundSeconds($bout),
            'timer_running' => $this->timer->isRunning($bout),
            'timer_remaining_seconds' => $this->timer->remainingSeconds($bout),
            'red_score' => $scores['red'],
            'blue_score' => $scores['blue'],
            'red_penalty' => $penalties['red'],
            'blue_penalty' => $penalties['blue'],
        ];
    }

    private function patternFields(Bout $bout): array
    {
        $locked = $bout->status === 'locked';
        $scores = PatternScore::query()->where('match_id', $bout->id)->orderBy('id')->pluck('score')->map(fn ($s) => (float) $s)->all();

        return [
            'round_number' => 1,
            'round_count' => 1,
            'round_seconds' => 0,
            'timer_running' => false,
            'timer_remaining_seconds' => 0,
            'red_score' => 0,
            'blue_score' => 0,
            'red_penalty' => 0,
            'blue_penalty' => 0,
            'pattern_scored_count' => count($scores),
            'final_score' => array_sum($scores),
            'judge_scores' => $locked ? $scores : [],
        ];
    }

    private function ageGroup(?Carbon $dob): ?string
    {
        if ($dob === null) {
            return null;
        }

        $age = $dob->diffInYears(now());

        foreach ((array) config('tournament.age_groups', []) as $group) {
            if ($age >= $group['min'] && ($group['max'] === null || $age <= $group['max'])) {
                return $group['label'];
            }
        }

        return null;
    }
}
