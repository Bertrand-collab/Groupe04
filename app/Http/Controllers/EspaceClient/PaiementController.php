<?php

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\Controller;
use App\Models\Facture;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Paiement Mobile Money SIMULÉ (projet pédagogique) : aucun opérateur n'est contacté.
 * On enregistre simplement un règlement MOBILE_MONEY du montant restant dû.
 * Les triggers de la base vérifient que le total réglé ne dépasse jamais le TTC (RG-18).
 */
class PaiementController extends Controller
{
    public function formulaire(Facture $facture)
    {
        $this->verifier($facture);

        return view('espace-client.paiement', [
            'facture' => $facture->load('document'),
            'solde'   => $facture->solde(),
        ]);
    }

    public function payer(Request $request, Facture $facture)
    {
        $this->verifier($facture);

        $donnees = $request->validate([
            'operateur' => 'required|in:MTN,ORANGE',
            'telephone' => ['required', 'regex:/^(\+237)?\s?6[0-9]{2}(\s?[0-9]{2}){3}$/'],
        ]);

        $reste = (int) $facture->solde()->solde_restant;
        if ($reste <= 0) {
            return redirect("/espace-client/factures/{$facture->id_document}")->with('erreur', 'Cette facture n\'a plus rien à payer.');
        }

        try {
            $facture->reglements()->create([
                'date_reglement' => now()->toDateString(),
                'montant'        => $reste,
                'mode_reglement' => 'MOBILE_MONEY',
                'reference'      => 'SIM-' . $donnees['operateur'] . '-' . Str::upper(Str::random(8)),
            ]);
        } catch (QueryException $e) {
            report($e);
            return back()->with('erreur', 'Paiement refusé. Réessayez.');
        }

        return redirect("/espace-client/factures/{$facture->id_document}")->with('succes', 'Paiement reçu. Merci !');
    }

    /** La facture doit appartenir au client connecté et être encore payable. */
    private function verifier(Facture $facture): void
    {
        $facture->loadMissing('document');
        abort_unless((int) $facture->document->id_client === (int) Auth::guard('client')->id(), 404);
        abort_unless(in_array($facture->statut_facture, ['EMISE', 'PARTIELLEMENT_PAYEE'], true), 404);
    }
}
