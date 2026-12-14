@php($modifiable = $modifiable ?? false)

<h2>Contenu</h2>

@forelse ($sections as $section)
    <h3>{{ $section->numero_ordre }}. {{ $section->titre }}</h3>

    <table border="1" cellpadding="6">
        <thead>
            <tr>
                <th>N°</th>
                <th>Désignation</th>
                <th>Quantité</th>
                <th>Prix unitaire HT</th>
                <th>Montant HT</th>
                @if ($modifiable)
                    <th></th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($section->lignes as $ligne)
                <tr>
                    <td>{{ $ligne->numero_ordre }}</td>
                    <td>{{ $ligne->article->designation }}</td>
                    <td>
                        @if ($ligne->detailMo)
                            {{ (float) $ligne->detailMo->nb_jours }} j × {{ $ligne->detailMo->nb_personnes }} pers.
                        @else
                            {{ (float) $ligne->quantite }} {{ $ligne->article->unite->code_unite }}
                        @endif
                    </td>
                    <td>{{ number_format($ligne->prix_unitaire_applique, 0, ',', ' ') }}</td>
                    <td>{{ number_format($montants[$ligne->id_ligne] ?? 0, 0, ',', ' ') }}</td>
                    @if ($modifiable)
                        <td>
                            <form method="POST" action="/lignes/{{ $ligne->id_ligne }}" style="display:inline"
                                  onsubmit="return confirm('Supprimer cette ligne ?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Supprimer</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $modifiable ? 6 : 5 }}">Aucune ligne dans cette section.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p>
        <strong>Sous-total : {{ number_format($sousTotaux[$section->id_section] ?? 0, 0, ',', ' ') }} FCFA</strong>
        @if ($modifiable)
            <form method="POST" action="/sections/{{ $section->id_section }}" style="display:inline"
                  onsubmit="return confirm('Supprimer cette section et toutes ses lignes ?')">
                @csrf
                @method('DELETE')
                <button type="submit">Supprimer la section</button>
            </form>
        @endif
    </p>
@empty
    <p>Aucune section pour le moment.</p>
@endforelse

<h2>Totaux</h2>
<p>
    Total brut HT : {{ number_format($totaux->total_brut_ht, 0, ',', ' ') }} FCFA<br>
    Remise
    @if ($document->remise_type === 'POURCENT')
        ({{ $document->remise_valeur }} %)
    @endif
    : {{ number_format($totaux->montant_remise, 0, ',', ' ') }} FCFA<br>
    Net HT : {{ number_format($totaux->net_ht, 0, ',', ' ') }} FCFA<br>
    TVA : {{ number_format($totaux->montant_tva, 0, ',', ' ') }} FCFA<br>
    <strong>Total TTC : {{ number_format($totaux->total_ttc, 0, ',', ' ') }} FCFA</strong>
</p>

<p>
    {{ $phraseLettres }} :
    <em>{{ \App\Support\MontantEnLettres::enFrancsCfa((int) $totaux->total_ttc) }}</em>
</p>