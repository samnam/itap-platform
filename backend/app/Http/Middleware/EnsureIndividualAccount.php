<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For features that belong to individual (user) accounts only: orders, AI tools, review tags,
 * device metadata. Company logins are refused: their ids overlap with user ids, and these
 * endpoints look records up by `user_id`.
 */
class EnsureIndividualAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() instanceof User) {
            return response()->json(['message' => 'This feature is only available for individual accounts.'], 403);
        }

        return $next($request);
    }
}
