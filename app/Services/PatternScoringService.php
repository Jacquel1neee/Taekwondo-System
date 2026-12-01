<?php

namespace App\Services;

use App\Models\Bout;
use App\Models\PatternScore;
use App\Models\Ring;
use Illuminate\Support\Facades\DB;

/**
 * Pattern / Poomsae 评分（GTF）。裁判从固定档位中选择总分，同一裁判对同一表演只保留一个分数，可修改直到锁定。
 */
class PatternScoringService
{
    public function __construct(
        private readonly BoutControlService $bouts,
        private readonly JudgeRegistryService $judges,
        private readonly LiveMatchBroadcaster $live,
        private readonly CompetitionRules $rules,
        private readonly MatchActionLogger $audit,
    ) {}

    public function submit(Ring $ring, string $judgeId, float $value): array
    {
        if (! $this->judges->isApproved($ring, $judgeId)) {
            return $this->outcome(false, 'Judge is not approved for this ring.');
        }

        $current = $this->bouts->currentBout($ring);

        if (! $current) {
            return $this->outcome(false, 'No performance is scheduled.');
        }

        [$outcome, $bout] = DB::transaction(function () use ($ring, $current, $judgeId, $value) {
            $bout = Bout::query()->whereKey($current->id)->lockForUpdate()->first();

            if (! $bout) {
                return [$this->outcome(false, 'Performance no longer exists.'), null];
            }

            if (! $this->rules->isPattern($bout)) {
                return [$this->outcome(false, 'This is not a pattern performance.'), null];
            }

            if (! in_array($bout->status, ['running', 'ended'], true)) {
                return [$this->outcome(false, "Scoring is closed: match is {$bout->status}."), null];
            }

            if (! in_array($value, $this->rules->allowedPatternScores($bout), true)) {
                return [$this->outcome(false, 'Choose one of the allowed scores.'), null];
            }

            $scores = PatternScore::query()->where('match_id', $bout->id);
            if (! (clone $scores)->where('judge_id', $judgeId)->exists()
                && $scores->count() >= $this->rules->judgeCount($bout)) {
                return [$this->outcome(false, 'All required judge scores have already been submitted.'), null];
            }

            PatternScore::query()->updateOrCreate(
                ['match_id' => $bout->id, 'judge_id' => $judgeId],
                ['score' => $value],
            );

            $this->audit->record($ring, $bout, 'judge', $judgeId, null, 'pattern_score', null, ['score' => $value]);

            return [$this->outcome(true, 'Score '.$this->format($value).' submitted.'), $bout];
        });

        if ($bout) {
            $this->live->publish($ring, $bout);
        }

        return $outcome;
    }

    /** 裁判自己提交的分数（裁判只能看到自己的分数）。 */
    public function ownScore(Bout $bout, string $judgeId): ?float
    {
        $score = PatternScore::query()->where('match_id', $bout->id)->where('judge_id', $judgeId)->value('score');

        return $score === null ? null : (float) $score;
    }

    /** 所有裁判分数（不含裁判身份），按提交顺序排列，用于观众显示。 */
    public function anonymousScores(Bout $bout): array
    {
        return PatternScore::query()
            ->where('match_id', $bout->id)
            ->orderBy('id')
            ->pluck('score')
            ->map(fn ($score) => (float) $score)
            ->all();
    }

    /** @return array<string, float> 裁判 ID => 分数，仅供 Chef 查看。 */
    public function judgeBreakdown(Bout $bout): array
    {
        return PatternScore::query()
            ->where('match_id', $bout->id)
            ->orderBy('id')
            ->get(['judge_id', 'score'])
            ->mapWithKeys(fn (PatternScore $row) => [$row->judge_id => (float) $row->score])
            ->all();
    }

    public function total(Bout $bout): float
    {
        return (float) PatternScore::query()->where('match_id', $bout->id)->sum('score');
    }

    private function format(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }

    private function outcome(bool $ok, string $message): array
    {
        return ['ok' => $ok, 'message' => $message];
    }
}
