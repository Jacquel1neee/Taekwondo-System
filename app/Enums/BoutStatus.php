<?php

namespace App\Enums;

enum BoutStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Paused = 'paused';
    case AwaitingGoldenKick = 'awaiting_golden_kick';
    case Ended = 'ended';
    case Locked = 'locked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Running => 'Running',
            self::Paused => 'Paused',
            self::AwaitingGoldenKick => 'Tie · Golden Kick',
            self::Ended => 'Ended',
            self::Locked => 'Locked',
        };
    }

    public function isLive(): bool
    {
        return $this === self::Running || $this === self::Paused;
    }
}
