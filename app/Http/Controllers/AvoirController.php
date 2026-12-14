<?php

namespace App\Http\Controllers;

use App\Models\Avoir;
use App\Models\Facture;
use App\Support\CopieDocument;
use App\Models\Article;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AvoirController extends Controller
{
    public function index()
    {
        $avoirs = Avoir::with(['document.client', 'factureCorrigee.document'])
            ->orderByDesc('id_document')
            ->get();

        return view('avoirs.index', ['avoirs'   => $avoirs]);
    }

    public function creer(Request $request, Facture $facture)
    {
        $donnees = $request->validate([
            'motif' => 'required|max:255',
        ]);

        if (!in_array($facture->statut_facture, ['EMISE', 'PARTIELLEMENT_PAYEE', 'PAYEE'])) {
            return back()->with('erreur', 'Un avoir ne peut corriger qu\'une facture émise et non déjà annulée.');
        }

        $solde = $facture->solde();

        if ($solde->total_ttc - $solde->total_avoirs <= 0) {
            return back()->with('erreur', 'Cette facture est déjà entièrement couverte par des avoirs.');
        }

        try {
            $idAvoir = DB::transaction(function () use ($facture, $donnees) {
                $source = $facture->document;
                $document = CopieDocument::dupliquerEnTete($source, 'AVOIR');

                Avoir::create([
                    'id_document'         => $document->id_document,
                    'motif'               => $donnees['motif'],
                    'id_facture_corrigee' => $facture->id_document,
                ]);

                CopieDocument::copierContenu($source, $document);

                return $document->id_document;
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('erreur', 'Création de l\'avoir impossible : ' . $this->messageBase($e));
        }

        return redirect("/avoirs/{$idAvoir}")->with('succes', 'Avoir créé en brouillon.');
    }

    public function voir(Avoir $avoir)
    {
        $avoir->load([
            'document.client',
            'document.adresseFacturation',
            'document.adresseExecution',
            'document.tauxTva',
            'factureCorrigee.document',
        ]);

        $sections = $avoir->document->sections()
            ->with([
                'lignes' => function ($requete) {
                    $requete->orderBy('numero_ordre');
                },
                'lignes.article.unite',
                'lignes.detailMo',
            ])
            ->orderBy('numero_ordre')
            ->get();

        return view('avoirs.voir', [
            'avoir'      => $avoir,
            'sections'   => $sections,
            'montants'   => DB::table('v_montant_ligne')
                                ->where('id_document', $avoir->id_document)
                                ->pluck('montant_ligne', 'id_ligne'),
            'sousTotaux' => DB::table('v_sous_total_section')
                                ->where('id_document', $avoir->id_document)
                                ->pluck('sous_total_section', 'id_section'),
            'totaux'     => $avoir->document->totaux(),
            'articles'   => Article::with(['famille', 'unite'])->where('actif', true)->orderBy('reference')->get(),
        ]);
    }

    public function emettre(Avoir $avoir)
    {
        if ($avoir->document->estEmis()) {
            return back()->with('erreur', 'Cet avoir est déjà émis.');
        }

        try {
            DB::transaction(function () use ($avoir) {
                DB::statement('CALL emettre_document(CAST(? AS INTEGER))', [$avoir->id_document]);
            });
        } catch (QueryException $e) {
            return back()->with('erreur', 'Émission impossible : ' . $this->messageBase($e));
        }

        return redirect("/avoirs/{$avoir->id_document}")->with('succes', 'Avoir émis : la facture est annulée.');
    }

    public function supprimer(Avoir $avoir)
    {
        if ($avoir->document->estEmis()) {
            return back()->with('erreur', 'Un avoir émis ne peut pas être supprimé.');
        }

        $idFacture = $avoir->id_facture_corrigee;

        try {
            $avoir->document->delete();
        } catch (QueryException $e) {
            return back()->with('erreur', 'Suppression impossible : ' . $this->messageBase($e));
        }

        return redirect("/factures/{$idFacture}")->with('succes', 'Brouillon d\'avoir supprimé.');
    }

    private function messageBase(QueryException $e): string
    {
        $texte = $e->errorInfo[2] ?? 'erreur inconnue';
        $premiereLigne = strtok($texte, "\n");

        return trim(preg_replace('/^[^:]*:\s*/', '', $premiereLigne));
    }

    public function motif(Request $request, Avoir $avoir)
    {
        if ($avoir->document->estEmis()) {
            return back()->with('erreur', 'Un avoir émis ne peut plus être modifié.');
        }

        $donnees = $request->validate([
            'motif' => 'required|max:255',
        ]);

        $avoir->motif = $donnees['motif'];
        $avoir->save();

        return redirect("/avoirs/{$avoir->id_document}")->with('succes', 'Motif modifié.');
    }
}