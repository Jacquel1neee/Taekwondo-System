<?php

namespace App\Livewire;

use App\Enums\BoutStatus;
use App\Livewire\Concerns\ReportsActionErrors;
use App\Models\Ring;
use App\Services\BoutControlService;
use App\Services\ChefAccess;
use App\Services\CompetitionRules;
use App\Services\JudgeRegistryService;
use App\Services\JudgeScoringService;
use App\Services\MatchTimerService;
use App\Services\PatternRankingService;
use App\Services\PatternScoringService;
use App\Services\ScoreboardService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('components.layouts.chef')]
class ChefRoomControl extends Component
{
    use ReportsActionErrors;

    private const ROUND_LABELS = [
        'main' => 'Round 1',
        'golden_kick' => 'Golden Kick',
    ];

    public int $ringId;

    public function mount(int $ringId): void
    {
        $this->ringId = $ringId;

        $this->authorizeChef();
    }

    public function hydrate(): void
    {
        $this->authorizeChef();
    }

    public function generatePin(JudgeRegistryService $judges): void
    {
        $this->runAction(function () use ($judges) {
            $ring = $this->findRing();

            if ($ring) {
                $this->notify($judges->generatePin($ring));
            }
        });
    }

    public function approveJudge(string $judgeId, JudgeRegistryService $judges): void
    {
        $this->runAction(function () use ($judgeId, $judges) {
            $ring = $this->findRing();

            if ($ring) {
                $this->notify($judges->approve($ring, $judgeId));
            }
        });
    }

    public function rejectJudge(string $judgeId, JudgeRegistryService $judges): void
    {
        $this->runAction(function () use ($judgeId, $judges) {
            $ring = $this->findRing();

            if ($ring) {
                $this->notify($judges->reject($ring, $judgeId));
            }
        });
    }

    public function startMatch(BoutControlService $bouts): void
    {
        $this->runBoutAction(fn ($ring) => $bouts->startMatch($ring));
    }

    public function pauseMatch(BoutControlService $bouts): void
    {
        $this->runBoutAction(fn ($ring) => $bouts->pauseMatch($ring));
    }

    public function resumeMatch(BoutControlService $bouts): void
    {
        $this->runBoutAction(fn ($ring) => $bouts->resumeMatch($ring));
    }

    /** Finish Match：比赛进入 ended，裁判可补最后分数。 */
    public function endMatch(BoutControlService $bouts): void
    {
        $this->runBoutAction(fn ($ring) => $bouts->endMatch($ring));
    }

    /** Confirm Result：多数决判定；平局进入 Golden Kick 裁定。 */
    public function confirmResult(BoutControlService $bouts): void
    {
        $this->runBoutAction(fn ($ring) => $bouts->confirmResult($ring));
    }

    public function nextRound(BoutControlService $bouts): void
    {
        $this->runBoutAction(fn ($ring) => $bouts->nextRound($ring));
    }

    public function nextMatch(BoutControlService $bouts): void
    {
        $this->runBoutAction(fn ($ring) => $bouts->nextMatch($ring));
    }

    /** 判罚：警告或犯规。理由可选。 */
    public function issueWarning(string $side, ?string $reason = null): void
    {
        $this->runAction(function () use ($side, $reason) {
            $ring = $this->findRing();

            if ($ring) {
                $this->notify(app(JudgeScoringService::class)->warn($ring, $this->chefRecorderId(), $side, $this->cleanReason($reason)));
            }
        });
    }

    public function issueFoul(string $side, ?string $reason = null): void
    {
        $this->runAction(function () use ($side, $reason) {
            $ring = $this->findRing();

            if ($ring) {
                $this->notify(app(JudgeScoringService::class)->foul($ring, $this->chefRecorderId(), $side, $this->cleanReason($reason)));
            }
        });
    }

    /** Golden Kick（平局）由 Chef 裁定，理由必填。 */
    public function decideGoldenKick(string $side, string $reason, BoutControlService $bouts): void
    {
        $this->runAction(function () use ($side, $reason, $bouts) {
            $ring = $this->findRing();

            if ($ring) {
                $this->notify($bouts->decideGoldenKick($ring, $side, $reason));
            }
        });
    }

    /** Winner：Chef 覆盖判定（理由必填）。 */
    public function overrideWinner(string $side, string $reason, BoutControlService $bouts): void
    {
        $this->runAction(function () use ($side, $reason, $bouts) {
            $ring = $this->findRing();

            if ($ring) {
                $this->notify($bouts->overrideWinner($ring, $side, $reason));
            }
        });
    }

    /** 取消资格（严重犯规），对方获胜，理由必填。 */
    public function disqualify(string $side, string $reason, BoutControlService $bouts): void
    {
        $this->runAction(function () use ($side, $reason, $bouts) {
            $ring = $this->findRing();

            if ($ring) {
                $this->notify($bouts->disqualify($ring, $side, $reason));
            }
        });
    }

    /** 实时快照变化后触发，重新渲染页面（数据均来自数据库）。 */
    #[On('ring-state-changed')]
    public function syncRingState(): void
    {
        $this->authorizeChef();
    }

    public function render(
        BoutControlService $bouts,
        JudgeRegistryService $judges,
        ScoreboardService $scoreboard,
        MatchTimerService $timer,
        CompetitionRules $rules,
        PatternScoringService $patterns,
        PatternRankingService $ranking,
    ) {
        $ring = Ring::query()->find($this->ringId);

        if (! $ring) {
            return view('livewire.chef-room-control', ['ring' => null]);
        }

        $bout = $bouts->currentBout($ring);
        $status = $bout ? BoutStatus::from($bout->status) : null;
        $isLive = $status?->isLive() ?? false;
        $isPattern = $bout ? $rules->isPattern($bout) : false;
        $isSparring = $bout ? $rules->isSparring($bout) : false;

        $breakdown = [];
        $scores = ['red' => 0, 'blue' => 0];
        $penalties = ['red' => 0, 'blue' => 0];

        if ($bout && $isSparring) {
            $breakdown = $scoreboard->judgeBreakdown($bout);
            $scores = $scoreboard->scores($bout);
            $penalties = $scoreboard->penalties($bout);
        }

        $patternBreakdown = $bout && $isPattern ? $patterns->judgeBreakdown($bout) : [];
        $categoryRanking = $bout && $isPattern && $bout->category_label
            ? $ranking->summary($bout->category_label)
            : null;

        return view('livewire.chef-room-control', [
            'ring' => $ring,
            'bout' => $bout,
            'isPattern' => $isPattern,
            'isSparring' => $isSparring,
            'statusLabel' => $status?->label() ?? '',
            'roundLabel' => self::ROUND_LABELS[$bout?->round_type] ?? '',
            'scores' => $scores,
            'penalties' => $penalties,
            'breakdown' => $breakdown,
            'patternBreakdown' => $patternBreakdown,
            'patternTotal' => $bout && $isPattern ? $patterns->total($bout) : 0,
            'categoryRanking' => $categoryRanking,
            'timerRunning' => $bout && $isSparring ? $timer->isRunning($bout) : false,
            'timerRemaining' => $bout && $isSparring ? $timer->remainingSeconds($bout) : 0,
            'roundSeconds' => $bout && $isSparring ? $timer->roundSeconds($bout) : 0,
            'roundNumber' => (int) ($bout?->round_number ?? 1),
            'pendingJudges' => $judges->pending($ring)->map(fn (array $judge) => [
                'id' => $judge['id'],
                'name' => $judge['name'],
                'joinedAt' => Carbon::parse($judge['joined_at'])->format('H:i:s'),
            ]),
            'approvedJudges' => $judges->roster($ring)->where('status', 'approved')->values(),
            'pinActive' => $ring->current_pin !== null && $ring->pin_expires_at?->isFuture(),
            'canStart' => $status === BoutStatus::Pending,
            'canPause' => $status === BoutStatus::Running && $isSparring,
            'canResume' => $status === BoutStatus::Paused && $isSparring,
            'canFinish' => $isLive || ($isPattern && $status === BoutStatus::Running),
            'canConfirm' => $status === BoutStatus::Ended,
            'canNextRound' => $isLive && $isSparring && $bout->round_number < $rules->roundCount($bout),
            'canNext' => $bout !== null && in_array($status, [BoutStatus::Pending, BoutStatus::Locked], true),
            'canPenalise' => $isSparring && ($status === BoutStatus::Running || $status === BoutStatus::Paused),
            'canDecideGolden' => $status === BoutStatus::AwaitingGoldenKick,
            'canOverride' => $isSparring && in_array($status, [BoutStatus::Running, BoutStatus::Paused, BoutStatus::Ended, BoutStatus::AwaitingGoldenKick], true),
            'canPatternLock' => $isPattern && $status === BoutStatus::Ended,
        ]);
    }

    private function runBoutAction(\Closure $action): void
    {
        $this->runAction(function () use ($action) {
            $ring = $this->findRing();

            if ($ring) {
                $this->notify($action($ring));
            }
        });
    }

    private function cleanReason(?string $reason): ?string
    {
        $reason = trim((string) $reason);

        return $reason === '' ? null : $reason;
    }

    /** 每次请求（包括 Livewire 更新）都校验 Chef 身份与 Ring 负责人；未通过则 403。 */
    private function authorizeChef(): void
    {
        $chef = app(ChefAccess::class);
        $user = auth()->user();

        abort_unless($chef->isChef($user), 403);

        $ring = Ring::query()->find($this->ringId);

        if ($ring) {
            abort_unless($chef->canManageRing($user, $ring), 403);
        }
    }

    private function chefRecorderId(): string
    {
        return 'chef:'.auth()->id();
    }

    private function findRing(): ?Ring
    {
        $ring = Ring::query()->find($this->ringId);

        if (! $ring) {
            $this->notify(['ok' => false, 'message' => 'Ring not found.']);
        }

        return $ring;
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
