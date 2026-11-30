<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSuperAdmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
             return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Only a User whose type is exactly super_admin. (The old check `! $user->type == 'super_admin'`
        // negated the type before comparing, so it let every individual user through.)
        $user = $request->user();
        if (! ($user instanceof \App\Models\User && $user->type === 'super_admin')) {
            return response()->json([
                'message' => 'Access Denied. You do not have Super Admin permissions.'
            ], 403); 
        }

        return $next($request);
    }
}