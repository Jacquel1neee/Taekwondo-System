<?php

namespace App\Services;

use App\Models\Bout;
use App\Models\MatchAction;
use App\Models\Ring;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * 审计记录器。所有比赛动作在同一事务中写入 match_actions，记录操作者、角色、动作、理由与时间。
 */
class MatchActionLogger
{
    public function record(
        Ring $ring,
        ?Bout $bout,
        string $role,
        ?string $actorId,
        ?string $actorName,
        string $action,
        ?string $reason = null,
        array $payload = [],
    ): void {
        MatchAction::create([
            'ring_id' => $ring->id,
            'match_id' => $bout?->id,
            'actor_role' => $role,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'action' => $action,
            'reason' => $reason,
            'payload' => $payload ?: null,
            'created_at' => now(),
        ]);
    }

    /** 记录当前登录 Chef 的动作；没有登录身份时记为 system（仅用于系统内部流程）。 */
    public function chef(Ring $ring, ?Bout $bout, string $action, ?string $reason = null, array $payload = []): void
    {
        $user = auth()->user();

        if ($user instanceof Authenticatable) {
            $this->record($ring, $bout, 'chef', (string) $user->getAuthIdentifier(), $user->name ?? null, $action, $reason, $payload);

            return;
        }

        $this->record($ring, $bout, 'system', null, null, $action, $reason, $payload);
    }
}
