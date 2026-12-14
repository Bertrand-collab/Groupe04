<?php

namespace App\Http\Controllers;

use App\Support\Rapports;
use Illuminate\Database\QueryException;

/**
 * Rapports métier (EBD-13) : les 10 requêtes de 05_requetes_metier.sql, consultables dans l'application.
 * Réservé au comptable et à l'administrateur (voir les routes) : ce sont des chiffres financiers.
 * Le contrôleur ne calcule rien : il lance la requête du rapport et affiche ce que la base renvoie.
 */
class RapportsController extends Controller
{
    /** Liste des rapports. */
    public function index()
    {
        return view('rapports.index', ['rapports' => Rapports::tous()]);
    }

    /** Un rapport : le tableau des résultats. */
    public function voir(string $code)
    {
        $rapport = Rapports::trouver($code);
        abort_if($rapport === null, 404);        // un code inconnu (Q11, abc…) donne « page introuvable »

        try {
            $lignes = Rapports::executer($rapport);
        } catch (QueryException $e) {
            report($e);                           // le détail va dans storage/logs/laravel.log
            return redirect('/rapports')->with('erreur', 'Le rapport ' . $rapport['code'] . ' n\'a pas pu être calculé.');
        }

        // Q10 : y a-t-il un trou ou un doublon dans la numérotation ?
        $anomalies = null;
        if ($rapport['code'] === 'Q10') {
            $anomalies = count(array_filter($lignes, fn ($l) => $l->trous != 0 || $l->doublons != 0));
        }

        return view('rapports.voir', [
            'rapport'   => $rapport,
            'lignes'    => $lignes,
            'totaux'    => Rapports::totaux($rapport, $lignes),
            'anomalies' => $anomalies,
        ]);
    }

    /** Le même rapport en fichier CSV (Excel français : séparateur « ; », accents conservés). */
    public function csv(string $code)
    {
        $rapport = Rapports::trouver($code);
        abort_if($rapport === null, 404);

        $lignes = Rapports::executer($rapport);
        $nom = 'rapport_' . strtolower($rapport['code']) . '_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rapport, $lignes) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");      // BOM UTF-8 : sans lui, Excel déforme les accents

            fputcsv($sortie, array_column($rapport['colonnes'], 'libelle'), ';', '"', '\\');
            foreach ($lignes as $ligne) {
                $valeurs = [];
                foreach ($rapport['colonnes'] as $col) {
                    $valeurs[] = Rapports::valeurCsv($ligne->{$col['champ']}, $col['type']);
                }
                fputcsv($sortie, $valeurs, ';', '"', '\\');
            }
            fclose($sortie);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
