<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        // Si l'utilisateur n'est pas connecté → 401
        if (!$user) {
            return response()->json(['error' => 'Non authentifié'], 401);
        }

        // Si l'utilisateur n'a pas un rôle autorisé → 403
        if (!in_array($user->role, $roles)) {
            return response()->json(['error' => 'Accès interdit'], 403);
        }

        return $next($request);
    }
}
