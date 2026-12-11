<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = $request->bearerToken() ? Auth::guard('sanctum') : Auth::guard('web');

        if (! $guard->check()) {
            return response()->json([
                'ok' => false,
                'message' => 'Unauthenticated. Send a Bearer token or use a valid login session cookie.',
            ], 401);
        }

        Auth::shouldUse($request->bearerToken() ? 'sanctum' : 'web');

        return $next($request);
    }
}
