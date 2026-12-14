<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Côté PERSONNEL : suivre les commandes passées en ligne et faire avancer leur statut. */
class CommandesEnLigneController extends Controller
{
    public function index()
    {
        $commandes = DB::table('commande as c')
            ->join('document as d', 'd.id_document', '=', 'c.id_document')
            ->join('client as cl', 'cl.id_client', '=', 'd.id_client')
            ->join('v_solde_facture as s', 's.id_document', '=', 'c.id_document')
            ->leftJoin('adresse as a', 'a.id_adresse', '=', 'c.id_adresse_livraison')
            ->select('c.*', 'd.numero', 'cl.nom as client', 'cl.telephone', 's.total_ttc', 's.solde_restant',
                     'a.quartier', 'a.ville')
            ->orderByRaw("CASE WHEN c.statut_commande IN ('LIVREE','ANNULEE') THEN 1 ELSE 0 END")   // les commandes en cours d'abord
            ->orderBy('c.date_commande')
            ->get();

        return view('staff.commandes', ['commandes' => $commandes]);
    }

    public function statut(Request $request, int $id)
    {
        $donnees = $request->validate([
            'statut_commande' => 'required|in:A_PREPARER,EN_PREPARATION,EXPEDIEE,LIVREE,ANNULEE',
        ]);

        $actuel = DB::table('commande')->where('id_document', $id)->value('statut_commande');
        if ($actuel === null) {
            abort(404);
        }
        if (in_array($actuel, ['LIVREE', 'ANNULEE'], true)) {
            return back()->with('erreur', 'Cette commande est terminée : son statut ne change plus.');
        }

        DB::table('commande')->where('id_document', $id)->update(['statut_commande' => $donnees['statut_commande']]);

        return back()->with('succes', 'Statut de la commande mis à jour.');
    }
}
