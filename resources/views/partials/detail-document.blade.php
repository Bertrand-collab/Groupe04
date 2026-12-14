{{-- Tableau d'un document (devis ou facture) : sections, lignes, sous-totaux, totaux. Montants fournis par la base. --}}
<table class="tableau tableau-document">
    <thead>
        <tr><th>N°</th><th>Désignation</th><th>Unité</th><th class="droite">Qté</th><th class="droite">P.U. HT</th><th class="droite">Montant HT</th></tr>
    </thead>
    @foreach ($sections as $section)
        <tbody>
            <tr class="titre-section"><th colspan="6">{{ $section->titre }}</th></tr>
            @foreach ($section->lignes as $ligne)
                <tr>
                    <td>{{ $ligne->numero_ordre }}</td>
                    <td>{{ $ligne->article->designation }}</td>
                    <td>{{ $ligne->article->unite->code_unite }}</td>
                    <td class="droite">
                        @if ($ligne->detailMo)
                            {{ rtrim(rtrim($ligne->detailMo->nb_jours, '0'), '.') }} × {{ $ligne->detailMo->nb_personnes }}
                        @else
                            {{ rtrim(rtrim($ligne->quantite, '0'), '.') }}
                        @endif
                    </td>
                    <td class="droite">@fcfa($ligne->prix_unitaire_applique)</td>
                    <td class="droite">@fcfa($montants[$ligne->id_ligne] ?? 0)</td>
                </tr>
            @endforeach
            <tr class="sous-total"><td colspan="5" class="droite">Sous-total</td><td class="droite">@fcfa($sousTotaux[$section->id_section] ?? 0)</td></tr>
        </tbody>
    @endforeach
    <tfoot>
        <tr><td colspan="5" class="droite">Total HT</td><td class="droite">@fcfa($totaux->total_brut_ht)</td></tr>
        @if ($totaux->montant_remise > 0)
            <tr><td colspan="5" class="droite">Remise</td><td class="droite">− @fcfa($totaux->montant_remise)</td></tr>
            <tr><td colspan="5" class="droite">Net HT</td><td class="droite">@fcfa($totaux->net_ht)</td></tr>
        @endif
        <tr>
            <td colspan="5" class="droite">
                @if ($document->tauxTva) TVA {{ rtrim(rtrim($document->tauxTva->taux, '0'), '.') }} %
                @else TVA (exonéré : {{ $document->motif_exoneration }}) @endif
            </td>
            <td class="droite">@fcfa($totaux->montant_tva)</td>
        </tr>
        <tr class="total"><td colspan="5" class="droite">Total TTC</td><td class="droite">@fcfa($totaux->total_ttc)</td></tr>
    </tfoot>
</table>
