<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Bloque l'accès si le rôle de l'utilisateur n'est pas dans la liste
class VerifierRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        if (! $request->user() || ! in_array($request->user()->role, $roles)) {
            abort(403, "Vous n'avez pas les droits pour accéder à cette page.");
        }

        return $next($request);
    }
}
