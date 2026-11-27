<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class JudgeRequestedJoin implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $ringId,
        public string $judgeId,
        public string $judgeName,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('ring.'.$this->ringId);
    }

    public function broadcastAs(): string
    {
        return 'judge-requested-join';
    }

    public function broadcastWith(): array
    {
        return [
            'judgeId' => $this->judgeId,
            'judgeName' => $this->judgeName,
        ];
    }
}
