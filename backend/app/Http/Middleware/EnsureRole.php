<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian di route: ->middleware('role:panitia,super_admin')
 * Pastikan middleware auth:sanctum dipasang lebih dulu.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            SecurityLog::record(
                'forbidden',
                'Percobaan akses endpoint di luar wewenang peran.',
                $request,
                $user?->id,
                $user?->email,
                403
            );

            throw new ApiException('FORBIDDEN', 'Kamu tidak punya akses ke halaman ini.', 403);
        }

        return $next($request);
    }
}