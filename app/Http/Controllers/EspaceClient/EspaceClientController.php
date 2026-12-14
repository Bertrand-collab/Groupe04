<?php

namespace App\Http\Controllers\EspaceClient;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PdfController;
use App\Models\Devis;
use App\Models\Document;
use App\Models\Facture;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Les pages privées du client : tableau de bord, devis, factures, commandes, PDF.
 * RÈGLE D'OR : un client ne voit QUE ses propres documents. Chaque page vérifie l'appartenance
 * et répond « introuvable » (404) plutôt que « interdit » : on ne révèle pas qu'un document existe.
 */
class EspaceClientController extends Controller
{
    private function idClient(): int
    {
        return (int) Auth::guard('client')->id();
    }

    private function proprietaire(Document $document): void
    {
        abort_unless((int) $document->id_client === $this->idClient(), 404);
    }

    public function accueil()
    {
        DB::select('SELECT expirer_devis()');
        $id = $this->idClient();

        return view('espace-client.accueil', [
            'client'          => Auth::guard('client')->user()->client,
            'devisAttente'    => $this->requeteDevis($id)->where('devis.statut_devis', 'ENVOYE')->get(),
            'facturesAPayer'  => DB::table('v_solde_facture as s')
                ->join('document as d', 'd.id_document', '=', 's.id_document')
                ->join('facture as f', 'f.id_document', '=', 's.id_document')
                ->where('d.id_client', $id)
                ->whereIn('f.statut_facture', ['EMISE', 'PARTIELLEMENT_PAYEE'])
                ->where('s.solde_restant', '>', 0)
                ->select('d.id_document', 'd.numero', 'd.date_emission', 's.solde_restant')
                ->get(),
            'commandesEnCours' => DB::table('commande as c')
                ->join('document as d', 'd.id_document', '=', 'c.id_document')
                ->where('d.id_client', $id)
                ->whereNotIn('c.statut_commande', ['LIVREE', 'ANNULEE'])
                ->count(),
        ]);
    }

    /** Devis du client : ceux émis, et ses propres demandes en cours de traitement. */
    private function requeteDevis(int $idClient)
    {
        return DB::table('devis')
            ->join('document as d', 'd.id_document', '=', 'devis.id_document')
            ->join('v_totaux_document as t', 't.id_document', '=', 'd.id_document')
            ->where('d.id_client', $idClient)
            ->where(fn ($q) => $q->whereNotNull('d.numero')->orWhere('d.origine', 'EN_LIGNE'))
            ->select('d.id_document', 'd.numero', 'd.date_creation', 'd.date_emission', 'd.origine',
                     'devis.statut_devis', 'devis.duree_validite_jours', 't.total_ttc')
            ->orderByDesc('d.id_document');
    }

    public function devis()
    {
        DB::select('SELECT expirer_devis()');

        return view('espace-client.devis.index', ['devis' => $this->requeteDevis($this->idClient())->get()]);
    }

    public function voirDevis(Devis $devis)
    {
        DB::select('SELECT expirer_devis()');
        $devis->refresh();
        $devis->load('document');
        $this->proprietaire($devis->document);

        return view('espace-client.devis.voir', ['devis' => $devis] + $this->detail($devis->document));
    }

    public function repondreDevis(Request $request, Devis $devis)
    {
        DB::select('SELECT expirer_devis()');
        $devis->refresh();
        $devis->load('document');
        $this->proprietaire($devis->document);

        $donnees = $request->validate(['reponse' => 'required|in:ACCEPTE,REFUSE']);

        if ($devis->statut_devis !== 'ENVOYE') {
            return back()->with('erreur', 'Ce devis n\'attend plus de réponse.');
        }

        $devis->statut_devis = $donnees['reponse'];
        $devis->save();

        return redirect("/espace-client/devis/{$devis->id_document}")
            ->with('succes', $donnees['reponse'] === 'ACCEPTE'
                ? 'Merci ! Votre acceptation est transmise, nous préparons la facture.'
                : 'Votre refus est enregistré.');
    }

    public function factures()
    {
        $factures = DB::table('facture as f')
            ->join('document as d', 'd.id_document', '=', 'f.id_document')
            ->join('v_solde_facture as s', 's.id_document', '=', 'f.id_document')
            ->where('d.id_client', $this->idClient())
            ->whereNotNull('d.numero')                      // le client ne voit que les factures émises
            ->select('d.id_document', 'd.numero', 'd.date_emission', 'f.statut_facture', 's.total_ttc', 's.solde_restant')
            ->orderByDesc('d.id_document')
            ->get();

        return view('espace-client.factures.index', ['factures' => $factures]);
    }

    public function voirFacture(Facture $facture)
    {
        $facture->load('document');
        $this->proprietaire($facture->document);
        abort_unless($facture->document->estEmis(), 404);

        return view('espace-client.factures.voir', [
            'facture'    => $facture,
            'solde'      => $facture->solde(),
            'reglements' => $facture->reglements()->orderBy('date_reglement')->orderBy('id_reglement')->get(),
        ] + $this->detail($facture->document));
    }

    public function commandes()
    {
        $commandes = DB::table('commande as c')
            ->join('document as d', 'd.id_document', '=', 'c.id_document')
            ->join('v_totaux_document as t', 't.id_document', '=', 'd.id_document')
            ->where('d.id_client', $this->idClient())
            ->select('c.*', 'd.numero', 't.total_ttc')
            ->orderByDesc('c.date_commande')
            ->get();

        return view('espace-client.commandes', ['commandes' => $commandes]);
    }

    /** PDF : on réutilise celui du personnel, après avoir vérifié que le document est bien à ce client. */
    public function pdfDevis(Devis $devis)
    {
        $devis->load('document');
        $this->proprietaire($devis->document);
        abort_unless($devis->document->estEmis(), 404);          // pas de PDF pour un brouillon

        return app(PdfController::class)->devis($devis);
    }

    public function pdfFacture(Facture $facture)
    {
        $facture->load('document');
        $this->proprietaire($facture->document);
        abort_unless($facture->document->estEmis(), 404);

        return app(PdfController::class)->facture($facture);
    }

    /** Sections, lignes, montants et totaux d'un document, tels que calculés par la base. */
    private function detail(Document $document): array
    {
        $document->load(['adresseFacturation', 'adresseExecution', 'tauxTva']);

        return [
            'document'   => $document,
            'sections'   => $document->sections()
                ->with(['lignes' => fn ($q) => $q->orderBy('numero_ordre'), 'lignes.article.unite', 'lignes.detailMo'])
                ->orderBy('numero_ordre')->get(),
            'montants'   => DB::table('v_montant_ligne')->where('id_document', $document->id_document)->pluck('montant_ligne', 'id_ligne'),
            'sousTotaux' => DB::table('v_sous_total_section')->where('id_document', $document->id_document)->pluck('sous_total_section', 'id_section'),
            'totaux'     => $document->totaux(),
        ];
    }
}
