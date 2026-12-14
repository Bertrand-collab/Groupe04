<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Client;
use App\Models\Devis;
use App\Models\Document;
use App\Models\TauxTva;
use App\Models\Facture;
use App\Support\CopieDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;

class DevisController extends Controller
{
    public function index()
    {   $this->expirerDevis();

        $devis = Devis::with('document.client')->orderByDesc('id_document')->get();

        return view('devis.index', ['devis' => $devis]);
    }

    public function creer(Client $client)
    {
        $adresses = $client->adresses;

        if($adresses->where('type_adresse','FACTURATION')->isEmpty()) {
            return redirect('/clients/' . $client->id_client)->with('erreur', 'Ajouter d\'abord une adresse de facturation à ce client.');
        }

        return view('devis.creer', [
            'client'               => $client,
            'adressesFacturation'  => $adresses->where('type_adresse', 'FACTURATION'),
            'adressesExecution'    => $adresses->where('type_adresse', 'CHANTIER_LIVARISON'),
            'taux'                 => $this->tauxEnVigueur(),
        ]);
    }

    public function enregistrer(Request $request, Client $client)
    {
        $donnees = $request->validate([
            'id_adresse_facturation'  => ['required',
                Rule::exists('adresse', 'id_adresse')->where('id_client', $client->id_client)->where('type_adresse', 'FACTURATION')],
            'id_adresse_execution'    => ['nullable',
                Rule::exists('adresse', 'id_adresse')->where('id_client', $client->id_client)->where('type_adresse', 'CHANTIER_LIVRAISON')],
            'duree_validite_jours'    => 'required|integer|min:1|max:365',
            'tva'                     => 'required|in:APPLICABLE,EXONERE',
            'motif_exoneration'        => 'required_if:tva,EXONERE|nullable|max:255',
        ]);

        $exonere = $donnees['tva'] === 'EXONERE';
        $taux = $this->tauxEnVigueur();

        if (!$exonere && $taux === null) {
            return back()->withInput()->withErrors(['tva' => 'Aucun taux n\'est en vigueur.']);
        }

        $document = DB::transaction(function () use ($client, $donnees, $exonere, $taux) {
            $document = Document::create([
                'type_document'          => 'DEVIS',
                'id_client'              => $client->id_client,
                'id_adresse_facturation' => $donnees['id_adresse_facturation'],
                'id_adresse_execution'   => $donnees['id_adresse_execution'] ?? null,
                'id_taux'                => $exonere ? null : $taux->id_taux,
                'motif_exoneration'      => $exonere ? $donnees['motif_exoneration'] : null,
            ]);

            $document->devis()->create([
                'duree_validite_jours' => $donnees['duree_validite_jours'],
            ]);

            return $document;
        });

        return redirect('/devis/' . $document->id_document)->with('succes', 'Brouillon de devis créé.');
    }

    public function voir(Devis $devis)
    {
        $this->expirerDevis();

        $devis->load([
            'document.client',
            'document.adresseFacturation',
            'document.adresseExecution',
            'document.tauxTva',
        ]);

        $sections = $devis->document->sections()
            ->with([
                'lignes' => function ($requete) {
                    $requete->orderBy('numero_ordre');
                },
                'lignes.article.unite',
                'lignes.detailMo',
            ])
            ->orderBy('numero_ordre')
            ->get();

        return view('devis.voir', [
            'devis'      => $devis,
            'sections'   => $sections,
            'articles'   => Article::with(['famille', 'unite'])->where('actif', true)->orderBy('reference')->get(),
            'montants'   => DB::table('v_montant_ligne')
                                ->where('id_document', $devis->id_document)
                                ->pluck('montant_ligne', 'id_ligne'),
            'sousTotaux' => DB::table('v_sous_total_section')
                                ->where('id_document', $devis->id_document)
                                ->pluck('sous_total_section', 'id_section'),
            'totaux'     => $devis->document->totaux(),
            'factures'   => Facture::with('document')->where('id_devis_origine', $devis->id_document)->get(),
        ]);
    }

    public function tauxEnVigueur()
    {
        return TauxTva::where("date_effet", '<=', now()->toDateString())->orderByDesc('date_effet')->first();
    }

    public function remise(Request $request, Devis $devis)
    {
        if ($devis->document->estEmis()) {
            return back()->with('erreur', 'Ce devis est émis : il n\'est plus modifiable.');
        }

        $donnees = $request->validate([
            'remise_type'   => 'nullable|in:POURCENT,MONTANT',
            'remise_valeur' => 'nullable|integer|min:0',
        ]);

        $type = $donnees['remise_type'] ?? null;
        $valeur = (int) ($donnees['remise_valeur'] ?? 0);

        if ($type === null || $valeur === 0) {
            $type = null;
            $valeur = 0;
        }

        if ($type === 'POURCENT' && $valeur > 100) {
            return back()->withInput()->withErrors(['remise_valeur' => 'Un pourcentage ne peut pas dépasser 100.']);
        }

        $brut = (int) $devis->document->totaux()->total_brut_ht;

        if ($type === 'MONTANT' && $valeur > $brut) {
            return back()->withInput()->withErrors(['remise_valeur' => 'La remise ne peut pas dépasser le total brut HT.']);
        }

        try {
            $document = $devis->document;
            $document->remise_type = $type;
            $document->remise_valeur = $valeur;
            $document->save();
        } catch (QueryException $e) {
            return back()->with('erreur', 'Modification impossible : le devis n\'est plus modifiable.');
        }

        return redirect("/devis/{$devis->id_document}")->with('succes', 'Remise enregistrée.');
    }

    public function emettre(Devis $devis)
    {
        if ($devis->document->estEmis()) {
            return back()->with('erreur', 'Ce devis est déjà émis.');
        }

        try {
            DB::transaction(function () use ($devis) {
                DB::statement('CALL emettre_document(CAST(? AS INTEGER))', [$devis->id_document]);
            });
        } catch (QueryException $e) {
            return back()->with('erreur', 'Émission impossible : ' . $this->messageBase($e));
        }

        return redirect("/devis/{$devis->id_document}")->with('succes', 'Devis émis.');
    }

    public function statut(Request $request, Devis $devis)
    {
        $donnees = $request->validate([
            'statut' => 'required|in:ACCEPTE,REFUSE',
        ]);

        $this->expirerDevis();
        $devis->refresh();

        if ($devis->statut_devis !== 'ENVOYE') {
            return back()->with('erreur', 'Seul un devis envoyé peut être accepté ou refusé.');
        }

        $devis->statut_devis = $donnees['statut'];
        $devis->save();

        return redirect("/devis/{$devis->id_document}")->with('succes', 'Statut mis à jour.');
    }

    private function expirerDevis(): void
    {
        DB::statement("
            UPDATE devis SET statut_devis = 'EXPIRE'
            WHERE statut_devis = 'ENVOYE'
              AND (SELECT date_emission FROM document WHERE document.id_document = devis.id_document)
                  + duree_validite_jours < CURRENT_DATE
        ");
    }

    private function messageBase(QueryException $e): string
    {
        $texte = $e->errorInfo[2] ?? 'erreur inconnue';
        $premiereLigne = strtok($texte, "\n");

        return trim(preg_replace('/^[^:]*:\s*/', '', $premiereLigne));
    }

    public function dupliquer(Devis $devis)
    {
        $source = $devis->document;
        $taux = $this->tauxEnVigueur();

        try {
            $idDevis = DB::transaction(function () use ($devis, $source, $taux) {
                $document = CopieDocument::dupliquerEnTete($source, 'DEVIS');

                if ($source->id_taux !== null && $taux !== null) {
                    $document->id_taux = $taux->id_taux;
                    $document->save();
                }

                $document->devis()->create([
                    'duree_validite_jours' => $devis->duree_validite_jours,
                ]);

                CopieDocument::copierContenu($source, $document);

                return $document->id_document;
            });
        } catch (QueryException $e) {
            return back()->with('erreur', 'Duplication impossible : ' . $this->messageBase($e));
        }

        return redirect("/devis/{$idDevis}")->with('succes', 'Devis dupliqué en brouillon.');
    }
}


