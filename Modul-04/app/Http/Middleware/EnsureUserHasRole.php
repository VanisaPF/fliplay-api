<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authorization middleware berbasis role. Dipakai setelah "auth:api":
 *
 *     ->middleware(['auth:api', 'role:creator'])
 *     ->middleware(['auth:api', 'role:creator,admin'])   // salah satu dari beberapa role
 *
 * 401 = belum login / token tidak valid (ditangani auth:api)
 * 403 = sudah login, tetapi role tidak punya hak akses
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user('api');

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! $user->hasRole(...$roles)) {
            return response()->json([
                'message' => 'Akses ditolak. Fitur ini hanya untuk role: '.implode(', ', $roles),
            ], 403);
        }

        return $next($request);
    }
}
