<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/**
 * EF-15 : tableau de bord.
 * Les chiffres viennent des vues SQL de 12_vues_tableau_de_bord.sql :
 * le contrôleur ne calcule rien, il lit et il affiche.
 */
class TableauDeBordController extends Controller
{
    public function afficher()
    {
        // Met à jour les devis dont la validité est dépassée avant d'afficher les chiffres (EF-09)
        DB::select('SELECT expirer_devis()');

        // Chiffre d'affaires net HT des 12 derniers mois (factures moins avoirs)
        $caMensuel = DB::table('v_ca_mensuel')
            ->where('mois', '>=', now()->subMonths(11)->startOfMonth()->toDateString())
            ->orderBy('mois')
            ->get();

        // Plus grand mois : sert à calculer la longueur des barres (en %)
        $maxMois = max(1, (int) $caMensuel->max('ca_net_ht'));

        $topClients = DB::table('v_ca_client')
            ->orderByDesc('ca_net_ht')
            ->limit(5)
            ->get();

        // Devis envoyés depuis plus de 15 jours et sans réponse
        $devisEnAttente = DB::table('v_devis_en_attente')
            ->where('jours_depuis_envoi', '>', 15)
            ->orderByDesc('jours_depuis_envoi')
            ->get();

        $facturesEchues = DB::table('v_factures_echues')
            ->orderByDesc('jours_de_retard')
            ->get();

        return view('tableau-de-bord', [
            'caMensuel'      => $caMensuel,
            'maxMois'        => $maxMois,
            'topClients'     => $topClients,
            'devisEnAttente' => $devisEnAttente,
            'facturesEchues' => $facturesEchues,
        ]);
    }
}
