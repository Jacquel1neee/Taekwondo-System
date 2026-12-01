<?php

namespace App\Services;

use App\Models\Bout;

/**
 * Competition Rule Engine：按 Bout 的 rule_key 读取规则参数。未知规则回退到默认规则。
 */
class CompetitionRules
{
    public function ruleKey(Bout $bout): string
    {
        $key = $bout->rule_key ?: config('tournament.default_rule');

        return config("tournament.rules.{$key}") ? $key : config('tournament.default_rule');
    }

    public function for(Bout $bout): array
    {
        return config('tournament.rules.'.$this->ruleKey($bout), []);
    }

    public function discipline(Bout $bout): string
    {
        return $this->for($bout)['discipline'] ?? 'sparring';
    }

    public function isPattern(Bout $bout): bool
    {
        return $this->discipline($bout) === 'pattern';
    }

    public function isSparring(Bout $bout): bool
    {
        return $this->discipline($bout) === 'sparring';
    }

    public function roundSeconds(Bout $bout): int
    {
        return (int) ($this->for($bout)['round_seconds'] ?? 90);
    }

    public function roundCount(Bout $bout): int
    {
        return (int) ($this->for($bout)['rounds'] ?? 1);
    }

    /** 多数决所需票数：超过裁判人数的一半。 */
    public function majority(Bout $bout): int
    {
        return intdiv((int) ($this->for($bout)['judges'] ?? 4), 2) + 1;
    }

    public function judgeCount(Bout $bout): int
    {
        return (int) ($this->for($bout)['judges'] ?? 4);
    }

    /** @return array<int, float> */
    public function allowedPatternScores(Bout $bout): array
    {
        return array_map('floatval', $this->for($bout)['allowed_scores'] ?? []);
    }
}
