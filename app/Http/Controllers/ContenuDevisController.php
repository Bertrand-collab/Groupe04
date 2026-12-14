<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Document;
use App\Models\Ligne;
use App\Models\Section;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class ContenuDevisController extends Controller
{
    public function ajouterSection(Request $request, Document $document)
    {
        if (!$this->peutModifier($document)) {
            return $this->refus($document);
        }

        $donnees = $request->validate([
            'titre' => 'required|max:150',
        ]);

        $ordre = ($document->sections()->max('numero_ordre') ?? 0) + 1;

        try {
            $document->sections()->create([
                'numero_ordre' => $ordre,
                'titre'        => $donnees['titre'],
            ]);
        } catch (QueryException $e) {
            return $this->refus($document);
        }

        return $this->retour($document)->with('succes', 'Section ajoutée.');
    }

    public function supprimerSection(Section $section)
    {
        $document = Document::find($section->id_document);

        if (!$this->peutModifier($document)) {
            return $this->refus($document);
        }

        try {
            $section->delete();
        } catch (QueryException $e) {
            return $this->refus($document);
        }

        return $this->retour($document)->with('succes', 'Section supprimée.');
    }

    public function ajouterLigne(Request $request, Document $document)
    {
        if (!$this->peutModifier($document)) {
            return $this->refus($document);
        }

        $donnees = $request->validate([
            'id_section' => ['required',
                Rule::exists('section', 'id_section')->where('id_document', $document->id_document)],
            'id_article' => ['required',
                Rule::exists('article', 'id_article')->where('actif', true)],
            'quantite'      => 'nullable|numeric|gt:0|max:99999999',
            'nb_jours'      => 'nullable|numeric|gt:0|max:9999',
            'nb_personnes'  => 'nullable|integer|min:1|max:999',
            'prix_unitaire' => 'nullable|integer|min:1|max:9999999999',
        ]);

        $article = Article::with('famille')->find($donnees['id_article']);
        $mainOeuvre = $article->famille->type_famille === 'MAIN_OEUVRE';

        if ($mainOeuvre && (empty($donnees['nb_jours']) || empty($donnees['nb_personnes']))) {
            return back()->withInput()->withErrors([
                'id_article' => 'Pour la main-d\'œuvre, indiquez le nombre de jours et de personnes.',
            ]);
        }

        if (!$mainOeuvre && empty($donnees['quantite'])) {
            return back()->withInput()->withErrors([
                'quantite' => 'La quantité est obligatoire pour cet article.',
            ]);
        }

        try {
            DB::transaction(function () use ($donnees, $article, $mainOeuvre) {
                $section = Section::find($donnees['id_section']);
                $ordre = ($section->lignes()->max('numero_ordre') ?? 0) + 1;

                $ligne = $section->lignes()->create([
                    'numero_ordre'           => $ordre,
                    'quantite'               => $mainOeuvre ? null : $donnees['quantite'],
                    'prix_unitaire_applique' => $donnees['prix_unitaire'] ?? $article->prix_unitaire_ht,
                    'id_article'             => $article->id_article,
                ]);

                if ($mainOeuvre) {
                    $ligne->detailMo()->create([
                        'nb_jours'     => $donnees['nb_jours'],
                        'nb_personnes' => $donnees['nb_personnes'],
                    ]);
                }
            });
        } catch (QueryException $e) {
            return back()->withInput()->with('erreur', 'Ajout impossible : le document n\'est plus modifiable.');
        }

        return $this->retour($document)->with('succes', 'Ligne ajoutée.');
    }

    public function supprimerLigne(Ligne $ligne)
    {
        $document = Document::find($ligne->section->id_document);

        if (!$this->peutModifier($document)) {
            return $this->refus($document);
        }

        try {
            $ligne->delete();
        } catch (QueryException $e) {
            return $this->refus($document);
        }

        return $this->retour($document)->with('succes', 'Ligne supprimée.');
    }

    public function remise(Request $request, Document $document)
    {
        if (!$this->peutModifier($document)) {
            return $this->refus($document);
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

        if ($type === 'MONTANT' && $valeur > (int) $document->totaux()->total_brut_ht) {
            return back()->withInput()->withErrors(['remise_valeur' => 'La remise ne peut pas dépasser le total brut HT.']);
        }

        try {
            $document->remise_type = $type;
            $document->remise_valeur = $valeur;
            $document->save();
        } catch (QueryException $e) {
            return $this->refus($document);
        }

        return $this->retour($document)->with('succes', 'Remise enregistrée.');
    }

    private function peutModifier(Document $document): bool
    {
        if ($document->numero !== null) {
            return false;
        }

        $roles = $document->type_document === 'DEVIS'
            ? ['COMMERCIAL', 'ADMINISTRATEUR']
            : ['COMPTABLE', 'ADMINISTRATEUR'];

        return in_array(Auth::user()->role, $roles);
    }

    private function refus(Document $document)
    {
        return $this->retour($document)
            ->with('erreur', 'Modification impossible : document émis ou action non autorisée.');
    }

    private function retour(Document $document)
    {
        $chemin = match ($document->type_document) {
            'DEVIS'   => 'devis',
            'FACTURE' => 'factures',
            default   => 'avoirs',
        };

        return redirect("/{$chemin}/{$document->id_document}");
    }
}