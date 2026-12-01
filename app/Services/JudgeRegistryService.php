<?php

namespace App\Services;

use App\Events\JudgeApproved;
use App\Events\JudgeRejected;
use App\Events\JudgeRequestedJoin;
use App\Events\RingStateChanged;
use App\Models\JudgeRegistration;
use App\Models\Ring;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * 裁判登记与批准。状态全部保存在 judge_registrations 表，服务重启或缓存清空后仍可恢复。
 */
class JudgeRegistryService
{
    public function __construct(private readonly MatchActionLogger $audit) {}

    public function pending(Ring $ring): Collection
    {
        return JudgeRegistration::query()
            ->where('ring_id', $ring->id)
            ->where('status', 'pending')
            ->orderBy('joined_at')
            ->get()
            ->map(fn (JudgeRegistration $registration) => [
                'id' => $registration->judge_id,
                'name' => $registration->name,
                'joined_at' => $registration->joined_at?->toIso8601String() ?? now()->toIso8601String(),
                'status' => $registration->status,
            ])
            ->values();
    }

    /** Judges who entered the PIN for this ring, newest first, with their approval status. */
    public function roster(Ring $ring): Collection
    {
        return JudgeRegistration::query()
            ->where('ring_id', $ring->id)
            ->orderByDesc('joined_at')
            ->get();
    }

    public function register(Ring $ring, string $judgeId, string $judgeName): array
    {
        $result = DB::transaction(function () use ($ring, $judgeId, $judgeName) {
            $registration = $this->lockedRegistration($ring, $judgeId);

            if ($registration?->status === 'approved') {
                return $this->outcome(true, 'Judge is already approved.');
            }

            if ($registration?->status === 'pending') {
                return $this->outcome(true, "Judge {$registration->name} is waiting for approval.");
            }

            $registration ??= new JudgeRegistration(['ring_id' => $ring->id, 'judge_id' => $judgeId]);
            $registration->fill([
                'name' => $judgeName,
                'status' => 'pending',
                'joined_at' => now(),
                'decided_at' => null,
            ])->save();

            $this->audit->record($ring, null, 'judge', $judgeId, $judgeName, 'join_requested');

            return $this->outcome(true, "Judge {$judgeName} is waiting for approval.", true);
        });

        if ($result['changed']) {
            $this->broadcastSafely(new JudgeRequestedJoin($ring->id, $judgeId, $judgeName));
        }

        return $result;
    }

    public function approve(Ring $ring, string $judgeId): array
    {
        $result = $this->decide($ring, $judgeId, 'approved');

        if ($result['ok']) {
            $this->broadcastSafely(new JudgeApproved($ring->id, $judgeId, $result['name']));
        }

        return $result;
    }

    public function reject(Ring $ring, string $judgeId): array
    {
        $result = $this->decide($ring, $judgeId, 'rejected');

        if ($result['ok']) {
            $this->broadcastSafely(new JudgeRejected($ring->id, $judgeId, $result['name']));
        }

        return $result;
    }

    public function generatePin(Ring $ring): array
    {
        $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $ring->update([
            'current_pin' => $pin,
            'pin_expires_at' => now()->endOfDay(),
        ]);

        $this->broadcastSafely(new RingStateChanged($ring->id, 'pin-generated'));

        return $this->outcome(true, 'New judge PIN generated.');
    }

    public function findRingByPin(string $pin): ?Ring
    {
        return Ring::query()
            ->where('current_pin', $pin)
            ->where('pin_expires_at', '>', now())
            ->first();
    }

    public function statusOf(Ring $ring, string $judgeId): ?string
    {
        return JudgeRegistration::query()
            ->where('ring_id', $ring->id)
            ->where('judge_id', $judgeId)
            ->value('status');
    }

    public function isApproved(Ring $ring, string $judgeId): bool
    {
        return $this->statusOf($ring, $judgeId) === 'approved';
    }

    private function decide(Ring $ring, string $judgeId, string $status): array
    {
        return DB::transaction(function () use ($ring, $judgeId, $status) {
            $registration = $this->lockedRegistration($ring, $judgeId);

            if (! $registration || $registration->status !== 'pending') {
                return $this->outcome(false, 'Judge request not found or already handled.');
            }

            $registration->update(['status' => $status, 'decided_at' => now()]);

            $this->audit->chef($ring, null, $status === 'approved' ? 'judge_approved' : 'judge_rejected', null, [
                'judge_id' => $judgeId,
            ]);

            return [
                ...$this->outcome(true, "Judge {$registration->name} {$status}.", true),
                'name' => $registration->name,
            ];
        });
    }

    private function lockedRegistration(Ring $ring, string $judgeId): ?JudgeRegistration
    {
        return JudgeRegistration::query()
            ->where('ring_id', $ring->id)
            ->where('judge_id', $judgeId)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Reverb 不可用时只记录日志，不影响已提交的登记状态。
     */
    private function broadcastSafely(object $event): void
    {
        try {
            broadcast($event);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function outcome(bool $ok, string $message, bool $changed = false): array
    {
        return ['ok' => $ok, 'message' => $message, 'changed' => $changed];
    }
}
