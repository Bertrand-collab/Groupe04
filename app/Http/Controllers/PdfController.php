<?php

namespace App\Http\Controllers;

use App\Models\Adresse;
use App\Models\Avoir;
use App\Models\Devis;
use App\Models\Document;
use App\Models\Entreprise;
use App\Models\Facture;
use App\Support\MontantEnLettres;
use App\Support\EmpreinteDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PdfController extends Controller
{
    // Délai de paiement par défaut des factures (le cahier des charges n'en fixe pas)
    private const ECHEANCE_JOURS = 30;

    private const ROMAINS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV'];

    public function devis(Devis $devis)
    {
        $document = $devis->document;
        $emission = $document->date_emission ? Carbon::parse($document->date_emission) : null;

        $donnees = $this->preparer($document, [
            'titre'           => 'DEVIS',
            'phraseLettres'   => 'Arrêté le présent devis à la somme de',
            'libelleEcheance' => $emission ? 'Valable jusqu’au' : null,
            'valeurEcheance'  => $emission ? $emission->copy()->addDays($devis->duree_validite_jours)->format('d/m/Y') : null,
            'reference'       => null,
            'motifAvoir'      => null,
            'libelleClient'   => 'Client',
            'conditions'      => $this->conditions([
                "Devis valable {$devis->duree_validite_jours} jours à compter de son émission.",
                Entreprise::courante()->delais,
                Entreprise::courante()->modes_paiement,
            ]),
        ]);

        return $this->envoyer($donnees, $document->numero ?? "devis-brouillon-{$document->id_document}");
    }

    public function facture(Facture $facture)
    {
        $document = $facture->document;
        $emission = $document->date_emission ? Carbon::parse($document->date_emission) : null;

        $reference = null;
        if ($facture->id_devis_origine) {
            $numeroDevis = Document::find($facture->id_devis_origine)->numero;
            $reference = "Devis d’origine : {$numeroDevis}";
        }

        $donnees = $this->preparer($document, [
            'titre'           => 'FACTURE',
            'phraseLettres'   => 'Arrêtée la présente facture à la somme de',
            'libelleEcheance' => $emission ? 'Échéance' : null,
            'valeurEcheance'  => $emission ? $emission->copy()->addDays(Entreprise::courante()->delai_paiement_jours)->format('d/m/Y') : null,
            'reference'       => $reference,
            'motifAvoir'      => null,
            'libelleClient'   => 'Facturer à',
            'conditions'      => $this->conditions([
                Entreprise::courante()->modes_paiement,
                Entreprise::courante()->penalites_retard,
            ]),
        ]);

        return $this->envoyer($donnees, $document->numero ?? "facture-brouillon-{$document->id_document}");
    }

    public function avoir(Avoir $avoir)
    {
        $document = $avoir->document;
        $numeroFacture = Document::find($avoir->id_facture_corrigee)->numero;

        $donnees = $this->preparer($document, [
            'titre'           => 'FACTURE D’AVOIR',
            'phraseLettres'   => 'Arrêté le présent avoir à la somme de',
            'libelleEcheance' => null,
            'valeurEcheance'  => null,
            'reference'       => "Facture corrigée : {$numeroFacture}",
            'motifAvoir'      => $avoir->motif,
            'libelleClient'   => 'Client',
            'conditions'      => ['Cet avoir vient en déduction de la facture référencée ci-dessus.'],
        ]);

        return $this->envoyer($donnees, $document->numero ?? "avoir-brouillon-{$document->id_document}");
    }

    private function preparer(Document $document, array $specifique): array
    {
        $entreprise = Entreprise::courante();

        abort_if(
            $entreprise === null,
            409,
            'Les paramètres de l\'entreprise ne sont pas renseignés : ouvrez la page Entreprise.'
        );

        $document->load(['client', 'adresseFacturation', 'adresseExecution', 'tauxTva']);

        $sections = $document->sections()
            ->with([
                'lignes' => function ($requete) {
                    $requete->orderBy('numero_ordre');
                },
                'lignes.article.unite',
                'lignes.detailMo',
            ])
            ->orderBy('numero_ordre')
            ->get();

        $montants = DB::table('v_montant_ligne')
            ->where('id_document', $document->id_document)
            ->pluck('montant_ligne', 'id_ligne');

        $sousTotaux = DB::table('v_sous_total_section')
            ->where('id_document', $document->id_document)
            ->pluck('sous_total_section', 'id_section');

        $totaux = $document->totaux();

        $lignesPdf = [];
        foreach ($sections as $indice => $section) {
            $lignes = [];
            foreach ($section->lignes as $ligne) {
                $quantite = $ligne->detailMo
                    ? $this->decimal($ligne->detailMo->nb_jours) . '×' . $ligne->detailMo->nb_personnes
                    : $this->decimal($ligne->quantite);

                $lignes[] = [
                    'n'           => $ligne->numero_ordre,
                    'designation' => $ligne->article->designation,
                    'unite'       => $ligne->article->unite->code_unite,
                    'quantite'    => $quantite,
                    'pu'          => $this->nombre($ligne->prix_unitaire_applique),
                    'montant'     => $this->nombre($montants[$ligne->id_ligne] ?? 0),
                ];
            }

            $lignesPdf[] = [
                'numeral'   => self::ROMAINS[$indice] ?? (string) ($indice + 1),
                'titre'     => $section->titre,
                'lignes'    => $lignes,
                'sousTotal' => $this->nombre($sousTotaux[$section->id_section] ?? 0),
            ];
        }

        $remise = (int) $totaux->montant_remise;

        $libelleTva = $document->tauxTva
            ? 'TVA ' . $this->decimal($document->tauxTva->taux) . ' %'
            : 'TVA (exonéré : ' . $document->motif_exoneration . ')';

        $comptes = [];
        foreach ($entreprise->comptes as $compte) {
            $comptes[] = $compte->type_compte === 'BANQUE'
                ? "Banque : {$compte->etablissement} – {$compte->numero_compte}"
                : "{$compte->etablissement} : {$compte->numero_compte}";
        }

        return array_merge([
            'numero'             => $document->numero ?? 'BROUILLON',
            'entreprise'         => $entreprise,
            'logo'               => $this->image($entreprise->logo_png),
            'cachet'             => $this->image($entreprise->cachet_png),
            'signature'          => $this->image($entreprise->signature_png),
            'capital'            => $this->nombre($entreprise->capital),
            'adresseEntreprise'  => trim("{$entreprise->quartier}, {$entreprise->ville}"
                                    . ($entreprise->boite_postale ? ' – ' . $entreprise->boite_postale : '')),
            'telephones'         => $entreprise->telephones->pluck('numero')->implode(' / '),
            'dateDocument'       => Carbon::parse($document->date_emission ?? $document->date_creation)->format('d/m/Y'),
            'client'             => $document->client,
            'adresseFacturation' => $this->adresse($document->adresseFacturation),
            'adresseExecution'   => $document->adresseExecution ? $this->adresse($document->adresseExecution) : null,
            'sections'           => $lignesPdf,
            'enLettres'          => MontantEnLettres::enFrancsCfa((int) $totaux->total_ttc),
            'totaux'             => [
                'brut'          => $this->nombre($totaux->total_brut_ht),
                'libelleRemise' => $document->remise_type === 'POURCENT' ? "Remise {$document->remise_valeur} %" : 'Remise',
                'remise'        => ($remise > 0 ? "\u{2212}" : '') . $this->nombre($remise),
                'net'           => $this->nombre($totaux->net_ht),
                'libelleTva'    => $libelleTva,
                'tva'           => $this->nombre($totaux->montant_tva),
                'ttc'           => $this->nombre($totaux->total_ttc),
            ],
            'comptes'            => $comptes,
            'qrcode'    => EmpreinteDocument::qrCode($document),
            'empreinte' => $document->numero ? substr(EmpreinteDocument::calculer($document), 0, 16) : null,
        ], $specifique);
    }

    private function envoyer(array $donnees, string $nomFichier)
    {
        $pdf = Pdf::loadView('pdf.document', $donnees)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont'   => 'DejaVu Sans',
                'isRemoteEnabled' => false,
            ]);

        // On génère d'abord le document, puis on écrit « Page x/y » sur chaque page
        $pdf->output();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $police = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text(
            $canvas->get_width() - 90,
            $canvas->get_height() - 34,
            'Page {PAGE_NUM}/{PAGE_COUNT}',
            $police,
            7,
            [0, 0, 0]
        );

        return $pdf->stream($nomFichier . '.pdf');
    }

    private function conditions(array $lignes): array
    {
        return array_values(array_filter($lignes));
    }

    private function image(?string $chemin): ?string
    {
        if (!$chemin) {
            return null;
        }

        $fichier = storage_path('app/public/' . $chemin);

        if (!is_file($fichier)) {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode(file_get_contents($fichier));
    }

    private function adresse($adresse): string
    {
        return $adresse->quartier . ', ' . $adresse->ville
            . ($adresse->complement ? ' – ' . $adresse->complement : '');
    }

    private function nombre($valeur): string
    {
        return number_format((float) $valeur, 0, ',', "\u{00A0}");
    }

    private function decimal($valeur): string
    {
        return rtrim(rtrim(number_format((float) $valeur, 2, ',', ''), '0'), ',');
    }
}