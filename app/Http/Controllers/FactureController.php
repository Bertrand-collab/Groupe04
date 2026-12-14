<?php

namespace App\Http\Controllers;

use App\Models\Devis;
use App\Models\Document;
use App\Models\Facture;
use App\Models\Article;
use App\Models\Client;
use App\Models\TauxTva;
use App\Support\CopieDocument;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;


class FactureController extends Controller
{
    public function index()
    {
        $factures = Facture::with('document.client')->orderByDesc('id_document')->get();

        return view('factures.index', ['factures' => $factures]);
    }

    public function convertir(Devis $devis)
    {
        if ($devis->statut_devis !== 'ACCEPTE') {
            return back()->with('erreur', 'Seul un devis accepté peut être converti en facture.');
        }

        try {
            $idFacture = DB::transaction(function () use ($devis) {
                $source = $devis->document;

                $document = CopieDocument::dupliquerEnTete($source, 'FACTURE');

                Facture::create([
                    'id_document'      => $document->id_document,
                    'id_devis_origine' => $devis->id_document,
                ]);

                
                CopieDocument::copierContenu($source, $document);

                return $document->id_document;
            });
        } catch (QueryException $e) {
            return back()->with('erreur', 'Conversion impossible : ' . $this->messageBase($e));
        }

        return redirect("/factures/{$idFacture}")->with('succes', 'Facture créée en brouillon à partir du devis.');
    }

    public function voir(Facture $facture)
    {
        $facture->load([
            'document.client',
            'document.adresseFacturation',
            'document.adresseExecution',
            'document.tauxTva',
        ]);

        $sections = $facture->document->sections()
            ->with([
                'lignes' => function ($requete) {
                    $requete->orderBy('numero_ordre');
                },
                'lignes.article.unite',
                'lignes.detailMo',
            ])
            ->orderBy('numero_ordre')
            ->get();

        return view('factures.voir', [
            'facture'    => $facture,
            'sections'   => $sections,
            'montants'   => DB::table('v_montant_ligne')
                                ->where('id_document', $facture->id_document)
                                ->pluck('montant_ligne', 'id_ligne'),
            'sousTotaux' => DB::table('v_sous_total_section')
                                ->where('id_document', $facture->id_document)
                                ->pluck('sous_total_section', 'id_section'),
            'totaux'     => $facture->document->totaux(),
            'solde'      => $facture->solde(),
            'reglements' => $facture->reglements()->orderBy('date_reglement')->orderBy('id_reglement')->get(),
            'articles'   => Article::with(['famille', 'unite'])->where('actif', true)->orderBy('reference')->get(),
        ]);
    }

    public function emettre(Facture $facture)
    {
        if ($facture->statut_facture !== 'BROUILLON') {
            return back()->with('erreur', 'Cette facture est déjà émise.');
        }

        try {
            DB::transaction(function () use ($facture) {
                DB::statement('CALL emettre_document(CAST(? AS INTEGER))', [$facture->id_document]);
            });
        } catch (QueryException $e) {
            return back()->with('erreur', 'Émission impossible : ' . $this->messageBase($e));
        }

        return redirect("/factures/{$facture->id_document}")->with('succes', 'Facture émise.');
    }

    public function supprimer(Facture $facture)
    {
        if ($facture->statut_facture !== 'BROUILLON') {
            return back()->with('erreur', 'Une facture émise ne peut pas être supprimée : utilisez un avoir.');
        }

        try {
            $facture->document->delete();
        } catch (QueryException $e) {
            return back()->with('erreur', 'Suppression impossible : ' . $this->messageBase($e));
        }

        return redirect('/factures')->with('succes', 'Brouillon de facture supprimé.');
    }

    private function messageBase(QueryException $e): string
    {
        $texte = $e->errorInfo[2] ?? 'erreur inconnue';
        $premiereLigne = strtok($texte, "\n");

        return trim(preg_replace('/^[^:]*:\s*/', '', $premiereLigne));
    }

    public function creerDirecte(Client $client)
    {
        $adresses = $client->adresses;

        if ($adresses->where('type_adresse', 'FACTURATION')->isEmpty()) {
            return redirect("/clients/{$client->id_client}")
                ->with('erreur', 'Ajoutez d\'abord une adresse de facturation à ce client.');
        }

        return view('factures.creer', [
            'client'              => $client,
            'adressesFacturation' => $adresses->where('type_adresse', 'FACTURATION'),
            'adressesExecution'   => $adresses->where('type_adresse', 'CHANTIER_LIVRAISON'),
            'taux'                => $this->tauxEnVigueur(),
        ]);
    }

    public function enregistrerDirecte(Request $request, Client $client)
    {
        $donnees = $request->validate([
            'id_adresse_facturation' => ['required',
                Rule::exists('adresse', 'id_adresse')
                    ->where('id_client', $client->id_client)
                    ->where('type_adresse', 'FACTURATION')],
            'id_adresse_execution' => ['nullable',
                Rule::exists('adresse', 'id_adresse')
                    ->where('id_client', $client->id_client)
                    ->where('type_adresse', 'CHANTIER_LIVRAISON')],
            'tva'               => 'required|in:APPLICABLE,EXONERE',
            'motif_exoneration' => 'required_if:tva,EXONERE|nullable|max:255',
        ]);

        $exonere = $donnees['tva'] === 'EXONERE';
        $taux = $this->tauxEnVigueur();

        if (!$exonere && $taux === null) {
            return back()->withInput()->withErrors(['tva' => 'Aucun taux de TVA n\'est en vigueur.']);
        }

        $idFacture = DB::transaction(function () use ($client, $donnees, $exonere, $taux) {
            $document = new Document();
            $document->forceFill([
                'type_document'          => 'FACTURE',
                'id_client'              => $client->id_client,
                'id_adresse_facturation' => $donnees['id_adresse_facturation'],
                'id_adresse_execution'   => $donnees['id_adresse_execution'] ?? null,
                'id_taux'                => $exonere ? null : $taux->id_taux,
                'motif_exoneration'      => $exonere ? $donnees['motif_exoneration'] : null,
            ])->save();

            Facture::create(['id_document' => $document->id_document]);

            return $document->id_document;
        });

        return redirect("/factures/{$idFacture}")->with('succes', 'Facture brouillon créée.');
    }

    public function rectifier(Facture $facture)
    {
        if ($facture->statut_facture !== 'ANNULEE_PAR_AVOIR') {
            return back()->with('erreur', 'Une facture rectificative se crée à partir d\'une facture annulée par un avoir.');
        }

        try {
            $idFacture = DB::transaction(function () use ($facture) {
                $source = $facture->document;
                $document = CopieDocument::dupliquerEnTete($source, 'FACTURE');

                Facture::create([
                    'id_document'      => $document->id_document,
                    'id_devis_origine' => $facture->id_devis_origine,
                ]);

                CopieDocument::copierContenu($source, $document);

                return $document->id_document;
            });
        } catch (QueryException $e) {
            return back()->with('erreur', 'Création impossible : ' . $this->messageBase($e));
        }

        return redirect("/factures/{$idFacture}")
            ->with('succes', 'Facture rectificative créée en brouillon : corrigez-la puis émettez-la.');
    }

    private function tauxEnVigueur()
    {
        return TauxTva::where('date_effet', '<=', now()->toDateString())
            ->orderByDesc('date_effet')
            ->first();
    }
}