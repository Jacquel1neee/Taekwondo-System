<?php

namespace App\Services;

use App\Models\Ring;
use Illuminate\Contracts\Auth\Authenticatable;

class RingChannelAccess
{
    public function __construct(
        private readonly ChefAccess $chef,
        private readonly JudgeRegistryService $judges,
    ) {}

    public function canSubscribe(int $ringId, ?Authenticatable $user): bool
    {
        $ring = Ring::query()->find($ringId);

        if (! $ring) {
            return false;
        }

        // 已登录账号只能是 Chef，且必须是该 Ring 的负责人；裁判没有账号，不可能持有此身份。
        if ($user !== null) {
            return $this->chef->canManageRing($user, $ring);
        }

        $judgeId = session('judge_id');

        if (is_string($judgeId)
            && (int) session('ring_id') === $ring->id
            && $this->judges->isApproved($ring, $judgeId)) {
            return true;
        }

        return (int) session('judge_pending.ring_id') === $ring->id;
    }
}
