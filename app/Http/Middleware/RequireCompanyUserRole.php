<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCompanyUserRole
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->company_id !== null && $request->user()?->role !== 'owner', 403);

        return $next($request);
    }
}