<?php

namespace App\Services;

use App\Models\Bout;
use App\Models\PatternScore;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pattern 排名（GTF）：同一类别中已锁定的表演，按总分排序，取前三名；前三名出现同分则需要加赛一场。
 */
class PatternRankingService
{
    public function __construct(private readonly CompetitionRules $rules) {}

    public function summary(string $categoryLabel): array
    {
        return $this->rank(Bout::query()->whereNull('category_id')->where('category_label', $categoryLabel));
    }

    public function forBout(Bout $bout): array
    {
        if ($bout->category_id === null) {
            return $this->summary($bout->category_label);
        }

        return $this->rank(Bout::query()->where('category_id', $bout->category_id));
    }

    private function rank(Builder $query): array
    {
        $rows = [];

        $bouts = $query
            ->where('status', 'locked')
            ->with('redCompetitor')
            ->get();

        foreach ($bouts as $bout) {
            if (! $this->rules->isPattern($bout)) {
                continue;
            }

            $rows[] = [
                'bout_id' => $bout->id,
                'competitor_id' => $bout->red_competitor_id,
                'name' => $bout->redCompetitor?->name,
                'total' => (float) PatternScore::query()->where('match_id', $bout->id)->sum('score'),
            ];
        }

        usort($rows, fn (array $a, array $b) => $b['total'] <=> $a['total']);

        $config = config('tournament.rules.pattern_gtf', []);
        $topN = (int) ($config['top_n'] ?? 3);
        $top = array_slice($rows, 0, $topN);

        $totals = array_column(array_slice($rows, 0, $topN + 1), 'total');
        $playoff = (bool) ($config['playoff_on_tie_in_top_n'] ?? false)
            && count($totals) > 1
            && count(array_unique($totals)) < count($totals);

        return [
            'ranking' => $rows,
            'top' => $top,
            'playoff' => $playoff,
        ];
    }
}
