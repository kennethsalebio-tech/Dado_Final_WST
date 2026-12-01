<?php

namespace App\Http\Middleware;

use App\Auth\JwtGuard;
use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckTokenAbility
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$required): Response
    {
        $guard = auth('jwt');
        $granted = $guard instanceof JwtGuard ? $guard->abilities() : [];

        if (in_array('*', $granted, true)) {
            return $next($request);
        }

        foreach ($required as $ability) {
            if (! in_array($ability, $granted, true)) {
                return ApiResponse::error(
                    "This token is missing the [{$ability}] ability.",
                    403,
                    code: 'missing_ability',
                );
            }
        }

        return $next($request);
    }
}
