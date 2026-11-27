<?php

namespace App\Livewire;

use App\Enums\BoutStatus;
use App\Livewire\Concerns\ReportsActionErrors;
use App\Models\Ring;
use App\Models\SparringScore;
use App\Services\BoutControlService;
use App\Services\CompetitionRules;
use App\Services\JudgeRegistryService;
use App\Services\JudgeScoringService;
use App\Services\MatchTimerService;
use App\Services\PatternScoringService;
use App\Services\ScoreboardService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('components.layouts.chef')]
class JudgeSparringPanel extends Component
{
    use ReportsActionErrors;

    /** Pattern 档位（与 config/tournament.php 中的 allowed_scores 一致，由服务端校验）。 */
    public int $ringId;

    public function mount(int $ringId, JudgeRegistryService $judges): void
    {
        $this->ringId = $ringId;

        $this->guardJudgeAccess();
        $this->authorizedRing($judges);
    }

    public function hydrate(): void
    {
        $this->guardJudgeAccess();
    }

    /** Sparring：裁判只能为红方或蓝方各 +1。 */
    public function score(string $side, JudgeRegistryService $judges, JudgeScoringService $scoring): void
    {
        $this->runAction(function () use ($side, $judges, $scoring) {
            $ring = $this->authorizedRing($judges);

            if ($ring) {
                $this->notify($scoring->score($ring, $this->judgeId(), $side, 1));
            }
        });
    }

    public function undoLast(JudgeRegistryService $judges, JudgeScoringService $scoring): void
    {
        $this->runAction(function () use ($judges, $scoring) {
            $ring = $this->authorizedRing($judges);

            if ($ring) {
                $this->notify($scoring->undoLast($ring, $this->judgeId()));
            }
        });
    }

    /** Pattern：从允许的档位中选择总分。 */
    public function submitPatternScore(float $value, JudgeRegistryService $judges, PatternScoringService $patterns): void
    {
        $this->runAction(function () use ($value, $judges, $patterns) {
            $ring = $this->authorizedRing($judges);

            if ($ring) {
                $this->notify($patterns->submit($ring, $this->judgeId(), $value));
            }
        });
    }

    /** 比赛状态或快照变化后触发，重新校验权限并重新渲染。 */
    #[On('judge-panel-sync')]
    public function syncState(JudgeRegistryService $judges): void
    {
        $this->runAction(function () use ($judges) {
            $this->authorizedRing($judges);
        });
    }

    public function render(
        BoutControlService $bouts,
        ScoreboardService $scoreboard,
        MatchTimerService $timer,
        CompetitionRules $rules,
        PatternScoringService $patterns,
    ) {
        $ring = Ring::query()->find($this->ringId);

        if (! $ring) {
            return view('livewire.judge-sparring-panel', ['ring' => null]);
        }

        $bout = $bouts->currentBout($ring);
        $status = $bout ? BoutStatus::from($bout->status) : null;
        $isPattern = $bout ? $rules->isPattern($bout) : false;

        $view = [
            'ring' => $ring,
            'bout' => $bout,
            'isPattern' => $isPattern,
            'statusLabel' => $status?->label() ?? '',
            'judgeName' => session('judge_name'),
            'blockedReason' => $this->blockedReason($status),
            'allowedScores' => $bout ? $rules->allowedPatternScores($bout) : [],
            'ownScore' => $bout && $isPattern ? $patterns->ownScore($bout, $this->judgeId()) : null,
            'canPatternScore' => $isPattern && in_array($status, [BoutStatus::Running, BoutStatus::Ended], true),
        ];

        if ($bout && ! $isPattern) {
            $scores = $scoreboard->scores($bout);
            $own = SparringScore::query()
                ->active()
                ->where('match_id', $bout->id)
                ->where('judge_id', $this->judgeId())
                ->where('round_type', $bout->round_type)
                ->selectRaw('side, SUM(points) as total')
                ->groupBy('side')
                ->pluck('total', 'side');

            $view += [
                'redScore' => $scores['red'],
                'blueScore' => $scores['blue'],
                'ownRed' => (int) ($own['red'] ?? 0),
                'ownBlue' => (int) ($own['blue'] ?? 0),
                'roundNumber' => (int) $bout->round_number,
                'roundCount' => $timer->roundCount($bout),
                'timerRunning' => $timer->isRunning($bout),
                'timerRemaining' => $timer->remainingSeconds($bout),
                'canScore' => $status === BoutStatus::Running || $status === BoutStatus::Ended,
            ];
        }

        return view('livewire.judge-sparring-panel', $view);
    }

    private function blockedReason(?BoutStatus $status): ?string
    {
        return match ($status) {
            null => 'No match is scheduled.',
            BoutStatus::Running, BoutStatus::Ended => null,
            BoutStatus::Pending => 'Waiting for the match to start.',
            BoutStatus::Paused => 'Match is paused',
            BoutStatus::AwaitingGoldenKick => 'Tie. The Chef is deciding the Golden Kick.',
            BoutStatus::Locked => 'Match is locked. Scoring is closed.',
        };
    }

    /** 裁判页面只允许匿名会话访问；已登录的 Chef 账号不能进入裁判面板。 */
    private function guardJudgeAccess(): void
    {
        abort_if(auth()->check(), 403);
    }

    /** 返回已批准且属于当前 Ring 的 Ring；否则清除裁判会话并跳转到入场页。 */
    private function authorizedRing(JudgeRegistryService $judges): ?Ring
    {
        $judgeId = session('judge_id');
        $ring = Ring::query()->find($this->ringId);

        if (is_string($judgeId) && $ring && (int) session('ring_id') === $ring->id && $judges->isApproved($ring, $judgeId)) {
            return $ring;
        }

        $this->leave('Join this ring with the PIN and wait for Chef approval.');

        return null;
    }

    private function leave(string $message): void
    {
        session()->forget(['judge_id', 'judge_name', 'ring_id']);
        session()->flash('toast', ['message' => $message, 'type' => 'error']);

        $this->redirectRoute('judge.join');
    }

    private function judgeId(): string
    {
        return (string) session('judge_id');
    }

    private function notify(array $result): void
    {
        $this->dispatch(
            'toast',
            message: $result['message'],
            type: $result['ok'] ? 'success' : 'error',
        );
    }
}
