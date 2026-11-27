<?php

namespace App\Http\Middleware;

use App\Models\Ring;
use App\Services\ChefAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureChefRingAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $chef = app(ChefAccess::class);
        $user = $request->user();

        abort_unless($chef->isChef($user), 403);

        $ring = Ring::query()->find((int) $request->route('ringId'));

        if ($ring) {
            abort_unless($chef->canManageRing($user, $ring), 403);
        }

        return $next($request);
    }
}
