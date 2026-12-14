<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** EF-17 : consultation du journal d'audit (RG-20) — réservé à l'administrateur. */
class JournalController extends Controller
{
    public function index(Request $request)
    {
        // On valide les filtres : on ne fait jamais confiance à ce qui vient du navigateur
        $filtres = $request->validate([
            'du'             => 'nullable|date',
            'au'             => 'nullable|date|after_or_equal:du',
            'action'         => 'nullable|in:CREATION,EMISSION,ANNULATION,SUPPRESSION',
            'type_objet'     => 'nullable|in:DEVIS,FACTURE,AVOIR,REGLEMENT,CLIENT',
            'id_utilisateur' => 'nullable|integer',
        ]);

        $requete = DB::table('journal as j')
            ->join('utilisateur as u', 'u.id_utilisateur', '=', 'j.id_utilisateur')
            ->select('j.*', 'u.login', 'u.nom_complet')
            ->orderByDesc('j.id_journal');

        // Chaque filtre rempli ajoute une condition (requêtes paramétrées : pas d'injection SQL)
        if (!empty($filtres['du']))             $requete->where('j.date_heure', '>=', $filtres['du']);
        if (!empty($filtres['au']))             $requete->where('j.date_heure', '<', \Carbon\Carbon::parse($filtres['au'])->addDay()->toDateString());
        if (!empty($filtres['action']))         $requete->where('j.action', $filtres['action']);
        if (!empty($filtres['type_objet']))     $requete->where('j.type_objet', $filtres['type_objet']);
        if (!empty($filtres['id_utilisateur'])) $requete->where('j.id_utilisateur', $filtres['id_utilisateur']);

        return view('journal.index', [
            'lignes'       => $requete->paginate(50)->withQueryString(),   // 50 lignes par page, filtres conservés
            'utilisateurs' => DB::table('utilisateur')->orderBy('login')->get(['id_utilisateur', 'login']),
            'filtres'      => $filtres,
        ]);
    }

    /** Adresse de la fiche d'un objet, quand elle existe (le règlement n'a pas de page propre). */
    public static function lien(string $type, int $id): ?string
    {
        return match ($type) {
            'DEVIS'   => "/devis/{$id}",
            'FACTURE' => "/factures/{$id}",
            'AVOIR'   => "/avoirs/{$id}",
            'CLIENT'  => "/clients/{$id}",
            default   => null,
        };
    }
}
