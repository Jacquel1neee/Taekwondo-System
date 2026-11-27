<?php

use App\Services\RingChannelAccess;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// 允许：该 Ring 的负责 Chef、该 Ring 已批准的裁判、该 Ring 待批准的裁判。匿名与跨 Ring 访问一律拒绝。
Broadcast::channel('ring.{ringId}', function ($user, $ringId) {
    return app(RingChannelAccess::class)->canSubscribe((int) $ringId, $user);
});
