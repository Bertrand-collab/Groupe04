<?php

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Entreprise;
use App\Models\Facture;
use App\Support\Panier;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Validation du panier. Deux possibilités :
 *  - « acheter »  : une vraie FACTURE est créée et émise tout de suite (numéro, immuable), plus une ligne « commande » ;
 *  - « devis »    : un DEVIS brouillon est créé ; le commercial le finalise et l'envoie.
 * Les montants sont calculés par la base (vues), pas ici : on enregistre seulement les lignes.
 */
class CommandeController extends Controller
{
    public function formulaire()
    {
        $lignes = Panier::lignes();
        if ($lignes->isEmpty()) {
            return redirect('/panier')->with('erreur', 'Votre panier est vide.');
        }

        $client = Auth::guard('client')->user()->client;
        $taux   = Panier::tauxEnVigueur();

        return view('espace-client.commande', [
            'lignes'   => $lignes,
            'taux'     => $taux,
            'totaux'   => Panier::totaux($lignes, $taux),
            'adresses' => $client->adresses,
        ]);
    }

    public function valider(Request $request)
    {
        $client = Auth::guard('client')->user()->client;

        $donnees = $request->validate([
            'action'               => 'required|in:acheter,devis',
            'mode_livraison'       => 'required_if:action,acheter|nullable|in:LIVRAISON,RETRAIT',
            // L'adresse choisie doit appartenir à CE client (on ne fait pas confiance au formulaire)
            'id_adresse_livraison' => ['nullable', Rule::exists('adresse', 'id_adresse')->where('id_client', $client->id_client)],
        ]);

        $achat = $donnees['action'] === 'acheter';
        if ($achat && $donnees['mode_livraison'] === 'LIVRAISON' && empty($donnees['id_adresse_livraison'])) {
            return back()->withInput()->withErrors(['id_adresse_livraison' => 'Choisissez une adresse de livraison.']);
        }

        $lignes = Panier::lignes();
        $taux   = Panier::tauxEnVigueur();
        if ($lignes->isEmpty()) {
            return redirect('/panier')->with('erreur', 'Votre panier est vide.');
        }
        if ($taux === null) {
            return back()->with('erreur', 'Commande impossible : aucun taux de TVA n\'est en vigueur.');
        }

        $adresseFacturation = $client->adresses()->where('type_adresse', 'FACTURATION')->orderBy('id_adresse')->first();
        if ($adresseFacturation === null) {
            return redirect('/espace-client/adresses')->with('erreur', 'Ajoutez d\'abord une adresse de facturation.');
        }

        $livraison = ($achat && $donnees['mode_livraison'] === 'RETRAIT') ? null : ($donnees['id_adresse_livraison'] ?? null);

        try {
            $id = DB::transaction(function () use ($client, $lignes, $taux, $achat, $donnees, $adresseFacturation, $livraison) {
                $document = new Document();
                // forceFill : « origine » n'est pas dans $fillable (on ne laisse pas un formulaire la fixer)
                $document->forceFill([
                    'type_document'          => $achat ? 'FACTURE' : 'DEVIS',
                    'origine'                => 'EN_LIGNE',
                    'id_client'              => $client->id_client,
                    'id_adresse_facturation' => $adresseFacturation->id_adresse,
                    'id_adresse_execution'   => $livraison,
                    'id_taux'                => $taux->id_taux,
                ])->save();

                if ($achat) {
                    Facture::create(['id_document' => $document->id_document]);
                } else {
                    $document->devis()->create([
                        'duree_validite_jours' => Entreprise::courante()->validite_devis_jours ?? 30,
                    ]);
                }

                $section = $document->sections()->create([
                    'numero_ordre' => 1,
                    'titre'        => $achat ? 'Commande en ligne' : 'Demande de devis en ligne',
                ]);

                foreach ($lignes as $i => $l) {
                    $section->lignes()->create([
                        'numero_ordre'           => $i + 1,
                        'quantite'               => $l->quantite,
                        'prix_unitaire_applique' => $l->article->prix_unitaire_ht,   // prix au moment de l'achat (RG-9)
                        'id_article'             => $l->article->id_article,
                    ]);
                }

                if ($achat) {
                    // Numéro unique et sans trou attribué par la procédure SQL (RG-14)
                    DB::statement('CALL emettre_document(CAST(? AS INTEGER))', [$document->id_document]);

                    DB::table('commande')->insert([
                        'id_document'          => $document->id_document,
                        'mode_livraison'       => $donnees['mode_livraison'],
                        'id_adresse_livraison' => $livraison,
                    ]);
                }

                return $document->id_document;
            });
        } catch (QueryException $e) {
            report($e);
            return back()->with('erreur', 'Votre commande n\'a pas pu être enregistrée. Réessayez ou contactez-nous.');
        }

        Panier::vider();

        return $achat
            ? redirect("/espace-client/factures/{$id}/payer")->with('succes', 'Commande enregistrée. Il ne reste qu\'à payer.')
            : redirect('/espace-client/devis')->with('succes', 'Votre demande de devis est transmise. Nous revenons vers vous rapidement.');
    }
}
