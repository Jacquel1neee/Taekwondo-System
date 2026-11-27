<?php

namespace App\Http\Controllers;

use App\Models\Ring;
use App\Services\BoutControlService;
use App\Services\LiveMatchBroadcaster;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DisplayController extends Controller
{
    public function show(int $ringId, BoutControlService $bouts, LiveMatchBroadcaster $live): View
    {
        $ring = Ring::query()->find($ringId);
        $bout = $ring ? $bouts->currentBout($ring) : null;

        return view('display.ring', [
            'ringId' => $ringId,
            'ringName' => $ring?->name,
            'snapshot' => $ring && $bout ? $live->snapshot($ring, $bout) : null,
        ]);
    }

    public function state(int $ringId, BoutControlService $bouts, LiveMatchBroadcaster $live): JsonResponse
    {
        $ring = Ring::query()->find($ringId);
        $bout = $ring ? $bouts->currentBout($ring) : null;

        return response()->json($ring && $bout ? $live->snapshot($ring, $bout) : null);
    }
}
