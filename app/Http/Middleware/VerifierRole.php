<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifierRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $utilisateur = $request->user();

        if ($utilisateur === null || !$utilisateur->aRole(...$roles)){
            abort(403, 'Accès refusé : votre rôle ne vous permet pas cette action.');
        }
        return $next($request);
    }
}
