<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class PinAttemptGuard
{
    private const MAX_FAILURES = 5;

    private const WINDOW_SECONDS = 300;

    private const LOCK_SECONDS = 300;

    public function secondsUntilUnlocked(string $key): int
    {
        $unlockAt = (int) Cache::get($this->lockKey($key), 0);

        return max(0, $unlockAt - now()->timestamp);
    }

    public function recordFailure(string $key): void
    {
        $failures = (int) Cache::get($this->failureKey($key), 0) + 1;

        if ($failures >= self::MAX_FAILURES) {
            Cache::put(
                $this->lockKey($key),
                now()->addSeconds(self::LOCK_SECONDS)->timestamp,
                self::LOCK_SECONDS,
            );
            Cache::forget($this->failureKey($key));

            return;
        }

        Cache::put($this->failureKey($key), $failures, self::WINDOW_SECONDS);
    }

    public function clear(string $key): void
    {
        Cache::forget($this->failureKey($key));
        Cache::forget($this->lockKey($key));
    }

    private function failureKey(string $key): string
    {
        return "pin-failures:{$key}";
    }

    private function lockKey(string $key): string
    {
        return "pin-lock:{$key}";
    }
}
