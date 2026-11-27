<?php

namespace App\Services;

use App\Models\Bout;
use App\Models\MatchResult;
use App\Models\SparringScore;

/**
 * Sparring 多数决判定。只创建 MatchResult，状态流转由 BoutControlService 负责。
 * 平局（无多数）进入 awaiting_golden_kick，由 Chef 裁定。
 */
class SparringResultService
{
    private const CHEF_PREFIX = 'chef:';

    public function __construct(
        private readonly ScoreboardService $scoreboard,
        private readonly CompetitionRules $rules,
    ) {}

    public function finalize(Bout $bout): array
    {
        $penalties = $this->scoreboard->penalties($bout);
        $judgeVerdicts = $this->judgeVerdicts($bout, $penalties['red'], $penalties['blue']);

        $votes = ['red' => 0, 'blue' => 0, 'draw' => 0];
        foreach ($judgeVerdicts as $verdict) {
            $votes[$verdict['verdict']]++;
        }

        $majority = $this->rules->majority($bout);

        $side = match (true) {
            $votes['red'] >= $majority => 'red',
            $votes['blue'] >= $majority => 'blue',
            default => null,
        };

        if ($side === null) {
            return [
                'result' => 'awaiting_golden_kick',
                'winner_id' => null,
                'votes' => $votes,
                'judge_verdicts' => $judgeVerdicts,
                'method' => null,
            ];
        }

        $winnerId = $side === 'red' ? $bout->red_competitor_id : $bout->blue_competitor_id;

        if ($existing = MatchResult::query()->where('match_id', $bout->id)->whereNull('reverted_at')->first()) {
            return [
                'result' => 'decided',
                'winner_id' => $existing->winner_competitor_id,
                'votes' => $votes,
                'judge_verdicts' => $judgeVerdicts,
                'method' => $existing->method,
            ];
        }

        MatchResult::create([
            'match_id' => $bout->id,
            'winner_competitor_id' => $winnerId,
            'method' => 'decision',
        ]);

        return [
            'result' => 'decided',
            'winner_id' => $winnerId,
            'votes' => $votes,
            'judge_verdicts' => $judgeVerdicts,
            'method' => 'decision',
        ];
    }

    private function judgeVerdicts(Bout $bout, int $penaltyRed, int $penaltyBlue): array
    {
        $totals = SparringScore::query()
            ->active()
            ->where('match_id', $bout->id)
            ->where('round_type', $bout->round_type)
            ->where('judge_id', 'not like', self::CHEF_PREFIX.'%')
            ->selectRaw('judge_id, side, SUM(points) as total')
            ->groupBy('judge_id', 'side')
            ->get();

        $byJudge = [];

        foreach ($totals as $row) {
            $byJudge[$row->judge_id][$row->side] = (int) $row->total;
        }

        $verdicts = [];

        foreach ($byJudge as $judgeId => $sides) {
            $red = ($sides['red'] ?? 0) - $penaltyRed;
            $blue = ($sides['blue'] ?? 0) - $penaltyBlue;

            $verdicts[$judgeId] = [
                'red' => $red,
                'blue' => $blue,
                'verdict' => $red > $blue ? 'red' : ($blue > $red ? 'blue' : 'draw'),
                'penalty_red' => $penaltyRed,
                'penalty_blue' => $penaltyBlue,
            ];
        }

        return $verdicts;
    }
}
