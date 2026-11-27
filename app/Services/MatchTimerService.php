<?php

namespace App\Services;

use App\Models\Bout;

/**
 * 比赛计时引擎（暂停制）。时间保存在 matches 表，刷新页面或重启服务后保持不变。
 */
class MatchTimerService
{
    public function __construct(private readonly CompetitionRules $rules) {}

    public function roundSeconds(Bout $bout): int
    {
        return $this->rules->roundSeconds($bout);
    }

    public function roundCount(Bout $bout): int
    {
        return $this->rules->roundCount($bout);
    }

    public function isRunning(Bout $bout): bool
    {
        return $bout->timer_started_ms !== null;
    }

    public function elapsedMs(Bout $bout, ?int $atMs = null): int
    {
        $elapsed = (int) $bout->timer_elapsed_ms;

        if ($this->isRunning($bout)) {
            $elapsed += max(0, ($atMs ?? now()->getTimestampMs()) - (int) $bout->timer_started_ms);
        }

        return min($elapsed, $this->roundSeconds($bout) * 1000);
    }

    public function remainingSeconds(Bout $bout, ?int $atMs = null): int
    {
        $remainingMs = max(0, $this->roundSeconds($bout) * 1000 - $this->elapsedMs($bout, $atMs));

        return (int) ceil($remainingMs / 1000);
    }

    public function start(Bout $bout): void
    {
        $bout->timer_elapsed_ms = 0;
        $bout->timer_started_ms = now()->getTimestampMs();
        $bout->round_number = 1;
        $bout->save();
    }

    public function pause(Bout $bout): void
    {
        if (! $this->isRunning($bout)) {
            return;
        }

        $bout->timer_elapsed_ms = $this->elapsedMs($bout);
        $bout->timer_started_ms = null;
        $bout->save();
    }

    public function resume(Bout $bout): void
    {
        if ($this->isRunning($bout) || $this->remainingSeconds($bout) === 0) {
            return;
        }

        $bout->timer_started_ms = now()->getTimestampMs();
        $bout->save();
    }

    public function nextRound(Bout $bout): bool
    {
        if ((int) $bout->round_number >= $this->roundCount($bout)) {
            return false;
        }

        $bout->round_number = (int) $bout->round_number + 1;
        $bout->timer_elapsed_ms = 0;
        $bout->timer_started_ms = now()->getTimestampMs();
        $bout->save();

        return true;
    }
}
