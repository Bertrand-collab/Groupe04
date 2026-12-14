<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class ReglementController extends Controller
{
    public function enregistrer(Request $request, Facture $facture)
    {
        if (!in_array($facture->statut_facture, ['EMISE', 'PARTIELLEMENT_PAYEE'])) {
            return back()->with('erreur', 'Cette facture ne peut pas recevoir de règlement.');
        }

        $donnees = $request->validate([
            'date_reglement' => 'required|date|before_or_equal:today',
            'montant'        => 'required|integer|min:1',
            'mode_reglement' => 'required|in:ESPECES,VIREMENT,CHEQUE,MOBILE_MONEY',
            'reference'      => 'nullable|max:60',
        ]);

        $reste = (int) $facture->solde()->solde_restant;

        if ($donnees['montant'] > $reste) {
            return back()->withInput()->withErrors([
                'montant' => 'Le montant dépasse le reste à payer (' . number_format($reste, 0, ',', ' ') . ' FCFA).',
            ]);
        }

        try {
            $facture->reglements()->create($donnees);
        } catch (QueryException $e) {
            return back()->withInput()->with('erreur', 'Règlement refusé par la base.');
        }

        return redirect("/factures/{$facture->id_document}")->with('succes', 'Règlement enregistré.');
    }
}