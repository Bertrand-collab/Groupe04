<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * VERSION MISE À JOUR (remplace celle du dossier propositions/).
 * Dit à PostgreSQL qui agit : un membre du personnel (guard « web ») ou un client en ligne
 * (guard « client »). Les triggers du journal lisent ces deux variables de session.
 */
class EnregistrerUtilisateurBase
{
    public function handle(Request $request, Closure $next): Response
    {
        $personnel = Auth::guard('web')->id();      // null si aucun membre du personnel n'est connecté
        $client    = Auth::guard('client')->id();   // null si aucun client n'est connecté

        DB::statement("SELECT set_config('app.id_utilisateur', ?, false)", [$personnel === null ? '' : (string) $personnel]);
        DB::statement("SELECT set_config('app.id_client', ?, false)",      [$client === null ? '' : (string) $client]);

        return $next($request);
    }
}
