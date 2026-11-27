<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * 公开实时频道：比分、计时、比赛状态的完整快照。Display、Chef 与裁判页面共用。
 */
class ScoreUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $ringId,
        public array $payload,
    ) {}

    public function broadcastOn(): Channel
    {
        return new Channel('ring.'.$this->ringId.'.live');
    }

    public function broadcastAs(): string
    {
        return 'score-updated';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
