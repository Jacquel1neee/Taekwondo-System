<?php

namespace App\Services;

use App\Models\Bout;
use App\Models\SparringScore;
use App\Models\Violation;

/**
 * 实时比分计算。只用于展示：裁判个人分数不对外暴露，正式胜负仍由 SparringResultService 的多数决决定。
 */
class ScoreboardService
{
    public function __construct(private readonly MatchTimerService $timer) {}

    /**
     * @return array{red: int, blue: int}
     */
    public function scores(Bout $bout): array
    {
        $breakdown = $this->judgeBreakdown($bout);

        return [
            'red' => $this->lowerMedian(array_column($breakdown, 'red')),
            'blue' => $this->lowerMedian(array_column($breakdown, 'blue')),
        ];
    }

    /**
     * @return array{red: int, blue: int}
     */
    public function penalties(Bout $bout): array
    {
        return [
            'red' => $this->penaltyFor($bout, 'red'),
            'blue' => $this->penaltyFor($bout, 'blue'),
        ];
    }

    /**
     * 每位裁判（不含 Chef 记录）在当前回合的原始分与扣分后的有效分。
     *
     * @return array<string, array{red: int, blue: int, red_raw: int, blue_raw: int}>
     */
    public function judgeBreakdown(Bout $bout): array
    {
        $penalties = $this->penalties($bout);

        $totals = SparringScore::query()
            ->active()
            ->where('match_id', $bout->id)
            ->where('round_type', $bout->round_type)
            ->where('judge_id', 'not like', 'chef:%')
            ->selectRaw('judge_id, side, SUM(points) as total')
            ->groupBy('judge_id', 'side')
            ->get();

        $raw = [];

        foreach ($totals as $row) {
            $raw[$row->judge_id][$row->side] = (int) $row->total;
        }

        $breakdown = [];

        foreach ($raw as $judgeId => $sides) {
            $redRaw = $sides['red'] ?? 0;
            $blueRaw = $sides['blue'] ?? 0;

            $breakdown[$judgeId] = [
                'red' => max(0, $redRaw - $penalties['red']),
                'blue' => max(0, $blueRaw - $penalties['blue']),
                'red_raw' => $redRaw,
                'blue_raw' => $blueRaw,
            ];
        }

        return $breakdown;
    }

    private function penaltyFor(Bout $bout, string $side): int
    {
        $counts = Violation::query()
            ->active()
            ->where('match_id', $bout->id)
            ->where('side', $side)
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return intdiv((int) ($counts['warning'] ?? 0), 3) + (int) ($counts['foul'] ?? 0);
    }

    /**
     * 只统计已有记录的裁判，取较小中位数，保证任何一位裁判的加分都能即时反映在比分板上。
     */
    private function lowerMedian(array $values): int
    {
        if ($values === []) {
            return 0;
        }

        sort($values);

        return (int) $values[intdiv(count($values) - 1, 2)];
    }
}
