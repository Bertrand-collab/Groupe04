<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** EF-16 : export CSV des documents d'une période, pour le comptable. */
class ExportController extends Controller
{
    public function formulaire()
    {
        return view('exports.documents', [
            'du' => now()->startOfMonth()->toDateString(),
            'au' => now()->toDateString(),
        ]);
    }

    public function documents(Request $request)
    {
        $donnees = $request->validate([
            'du' => 'required|date',
            'au' => 'required|date|after_or_equal:du',
        ]);

        // Un seul SELECT : les montants viennent des vues (jamais recalculés en PHP)
        $requete = DB::table('document as d')
            ->join('client as c', 'c.id_client', '=', 'd.id_client')
            ->join('v_totaux_document as t', 't.id_document', '=', 'd.id_document')
            ->leftJoin('devis as dv', 'dv.id_document', '=', 'd.id_document')
            ->leftJoin('facture as f', 'f.id_document', '=', 'd.id_document')
            ->leftJoin('v_solde_facture as s', 's.id_document', '=', 'd.id_document')
            ->whereNotNull('d.numero')                              // seulement les documents émis
            ->whereBetween('d.date_emission', [$donnees['du'], $donnees['au']])
            ->orderBy('d.date_emission')
            ->orderBy('d.numero')
            ->select([
                'd.numero', 'd.type_document', 'd.date_emission',
                'c.code_client', 'c.nom as client', 'c.niu',
                DB::raw('COALESCE(dv.statut_devis, f.statut_facture, \'EMIS\') AS statut'),
                't.total_brut_ht', 't.montant_remise', 't.net_ht', 't.montant_tva', 't.total_ttc',
                's.total_regle', 's.solde_restant',
            ]);

        $nom = "documents_{$donnees['du']}_{$donnees['au']}.csv";

        // streamDownload envoie le fichier au fur et à mesure : pas de gros fichier en mémoire
        return response()->streamDownload(function () use ($requete) {
            $sortie = fopen('php://output', 'w');

            // BOM UTF-8 : sans lui, Excel affiche « Ã© » à la place des accents
            fwrite($sortie, "\xEF\xBB\xBF");

            // Séparateur « ; » : c'est celui d'Excel en version française
            $ecrire = fn(array $ligne) => fputcsv($sortie, $ligne, ';', '"', '\\');

            $ecrire(['Numéro', 'Type', 'Date émission', 'Code client', 'Client', 'NIU client', 'Statut',
                     'Total brut HT', 'Remise', 'Net HT', 'TVA', 'Total TTC', 'Réglé', 'Reste à payer']);

            foreach ($requete->cursor() as $l) {    // cursor() lit ligne par ligne
                $signe = $l->type_document === 'AVOIR' ? -1 : 1;   // un avoir vient en déduction
                $ecrire([
                    $l->numero, $l->type_document, $l->date_emission,
                    $l->code_client, $l->client, $l->niu, $l->statut,
                    $signe * $l->total_brut_ht, $signe * $l->montant_remise, $signe * $l->net_ht,
                    $signe * $l->montant_tva, $signe * $l->total_ttc,
                    $l->total_regle, $l->solde_restant,
                ]);
            }
            fclose($sortie);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
