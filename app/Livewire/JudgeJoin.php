<?php

namespace App\Livewire;

use App\Livewire\Concerns\ReportsActionErrors;
use App\Models\Ring;
use App\Services\JudgeRegistryService;
use App\Services\PinAttemptGuard;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('components.layouts.chef')]
class JudgeJoin extends Component
{
    use ReportsActionErrors;

    private const NAME_MAX_LENGTH = 50;

    private const JOIN_ATTEMPTS_PER_MINUTE = 10;

    public string $pin = '';

    public string $judgeName = '';

    public ?string $pendingJudgeId = null;

    public ?int $pendingRingId = null;

    public function mount(JudgeRegistryService $judges): void
    {
        $approvedRing = $this->approvedRing($judges);

        if ($approvedRing) {
            $this->redirectRoute('judge.panel', ['ringId' => $approvedRing->id]);

            return;
        }

        $pending = session('judge_pending');

        if (is_array($pending)) {
            $this->pendingJudgeId = $pending['id'];
            $this->pendingRingId = $pending['ring_id'];

            $this->resolveDecision($judges);
        }
    }

    public function join(JudgeRegistryService $judges, PinAttemptGuard $guard): void
    {
        $this->runAction(function () use ($judges, $guard) {
            $this->joinRing($judges, $guard);
        });
    }

    /**
     * 浏览器收到 JudgeApproved / JudgeRejected 广播后触发，由服务端以登记表为准判断结果。
     */
    #[On('judge-decision-received')]
    public function checkDecision(JudgeRegistryService $judges): void
    {
        $this->runAction(function () use ($judges) {
            if ($this->pendingJudgeId !== null) {
                $this->resolveDecision($judges);
            }
        });
    }

    private function joinRing(JudgeRegistryService $judges, PinAttemptGuard $guard): void
    {
        $this->pin = trim($this->pin);
        $this->judgeName = trim($this->judgeName);

        if (! RateLimiter::attempt('judge-join:'.request()->ip(), self::JOIN_ATTEMPTS_PER_MINUTE, fn () => true)) {
            $this->notify(false, 'Too many attempts. Please wait a minute and try again.');

            return;
        }

        $lockKey = 'pin:'.session()->getId();
        $secondsLeft = $guard->secondsUntilUnlocked($lockKey);

        if ($secondsLeft > 0) {
            $this->notify(false, 'Too many wrong PIN attempts. Try again in '.ceil($secondsLeft / 60).' minute(s).');

            return;
        }

        if (session()->has('judge_pending')) {
            $this->notify(false, 'Your request is already waiting for approval.');

            return;
        }

        if ($this->judgeName === '') {
            $this->notify(false, 'Judge name is required.');

            return;
        }

        if (mb_strlen($this->judgeName) > self::NAME_MAX_LENGTH) {
            $this->notify(false, 'Judge name may not exceed 50 characters.');

            return;
        }

        if ($this->pin === '') {
            $this->notify(false, 'PIN is required.');

            return;
        }

        if (! preg_match('/^\d{6}$/', $this->pin)) {
            $this->notify(false, 'PIN must be 6 digits.');

            return;
        }

        $ring = $judges->findRingByPin($this->pin);

        if (! $ring) {
            $guard->recordFailure($lockKey);
            $this->notify(false, 'Invalid or expired PIN.');

            return;
        }

        $guard->clear($lockKey);

        if ($this->approvedRing($judges)?->is($ring)) {
            $this->notify(false, 'You are already approved for this ring.');

            return;
        }

        $judgeId = (string) Str::uuid();
        $result = $judges->register($ring, $judgeId, $this->judgeName);

        if (! $result['ok']) {
            $this->notify(false, $result['message']);

            return;
        }

        session(['judge_pending' => [
            'id' => $judgeId,
            'name' => $this->judgeName,
            'ring_id' => $ring->id,
        ]]);

        $this->pendingJudgeId = $judgeId;
        $this->pendingRingId = $ring->id;
        $this->pin = '';

        $this->notify(true, 'Request sent. Waiting for Chef approval...');
    }

    private function resolveDecision(JudgeRegistryService $judges): void
    {
        $ring = $this->pendingRingId ? Ring::query()->find($this->pendingRingId) : null;

        if (! $ring || $this->pendingJudgeId === null) {
            $this->clearPending();

            return;
        }

        $status = $judges->statusOf($ring, $this->pendingJudgeId);

        if ($status === 'approved') {
            $judgeName = session('judge_pending.name');

            session()->regenerate();
            session([
                'judge_id' => $this->pendingJudgeId,
                'judge_name' => $judgeName,
                'ring_id' => $ring->id,
            ]);

            session()->forget('judge_pending');
            session()->flash('toast', ['message' => 'Approved. Welcome to the judge panel.', 'type' => 'success']);

            $this->redirectRoute('judge.panel', ['ringId' => $ring->id]);

            return;
        }

        if ($status === 'rejected') {
            $this->clearPending();
            $this->notify(false, 'The Chef rejected your request. Please enter the PIN again.');

            return;
        }

        if ($status === null) {
            $this->clearPending();
            $this->notify(false, 'Your request has expired. Please enter the PIN again.');
        }
    }

    private function clearPending(): void
    {
        session()->forget('judge_pending');

        $this->pendingJudgeId = null;
        $this->pendingRingId = null;
    }

    private function approvedRing(JudgeRegistryService $judges): ?Ring
    {
        $judgeId = session('judge_id');
        $ringId = (int) session('ring_id');

        if (! is_string($judgeId) || $ringId === 0) {
            return null;
        }

        $ring = Ring::query()->find($ringId);

        return $ring && $judges->isApproved($ring, $judgeId) ? $ring : null;
    }

    private function notify(bool $ok, string $message): void
    {
        $this->dispatch('toast', message: $message, type: $ok ? 'success' : 'error');
    }
}
