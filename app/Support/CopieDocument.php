<?php

namespace App\Support;

use App\Models\Document;

class CopieDocument
{
    public static function dupliquerEnTete(Document $source, string $type): Document
    {
        $document = new Document();
        $document->forceFill([
            'type_document'          => $type,
            'id_client'              => $source->id_client,
            'id_adresse_facturation' => $source->id_adresse_facturation,
            'id_adresse_execution'   => $source->id_adresse_execution,
            'id_taux'                => $source->id_taux,
            'motif_exoneration'      => $source->motif_exoneration,
            'remise_type'            => $source->remise_type,
            'remise_valeur'          => $source->remise_valeur,
        ])->save();

        return $document;
    }

    public static function copierContenu(Document $source, Document $cible): void
    {
        $sections = $source->sections()
            ->with('lignes.detailMo')
            ->orderBy('numero_ordre')
            ->get();

        foreach ($sections as $section) {
            $nouvelleSection = $cible->sections()->create([
                'numero_ordre' => $section->numero_ordre,
                'titre'        => $section->titre,
            ]);

            foreach ($section->lignes as $ligne) {
                $nouvelleLigne = $nouvelleSection->lignes()->create([
                    'numero_ordre'           => $ligne->numero_ordre,
                    'quantite'               => $ligne->quantite,
                    'prix_unitaire_applique' => $ligne->prix_unitaire_applique,
                    'id_article'             => $ligne->id_article,
                ]);

                if ($ligne->detailMo) {
                    $nouvelleLigne->detailMo()->create([
                        'nb_jours'     => $ligne->detailMo->nb_jours,
                        'nb_personnes' => $ligne->detailMo->nb_personnes,
                    ]);
                }
            }
        }
    }
}