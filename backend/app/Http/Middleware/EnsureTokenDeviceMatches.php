<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureTokenDeviceMatches
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $boundUa = collect($token->abilities ?? [])
                ->first(fn ($ability) => is_string($ability) && str_starts_with($ability, 'ua:'));

            $currentUa = 'ua:' . hash('sha256', (string) $request->userAgent());

            if ($boundUa !== null && ! hash_equals($boundUa, $currentUa)) {
                $token->delete();

                throw new ApiException(
                    'TOKEN_DEVICE_MISMATCH',
                    'Sesi tidak valid untuk perangkat ini. Silakan masuk kembali.',
                    401
                );
            }
        }

        return $next($request);
    }
}
