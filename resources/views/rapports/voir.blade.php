@extends('layouts.gestion')
@section('titre', $rapport['code'] . ' – ' . $rapport['titre'])

@section('contenu')
    <a href="/rapports" class="lien-retour">← Tous les rapports</a>

    <h1>{{ $rapport['code'] }}. {{ $rapport['titre'] }}</h1>
    <p><strong>Question :</strong> {{ $rapport['question'] }}</p>
    <p class="petit"><strong>Méthode :</strong> {{ $rapport['methode'] }}</p>

    {{-- Q10 : verdict clair sur la numérotation --}}
    @if ($anomalies !== null)
        @if ($anomalies === 0)
            <div class="alerte alerte-succes">Numérotation saine : aucun trou, aucun doublon.</div>
        @else
            <div class="alerte alerte-erreur">{{ $anomalies }} série(s) avec un trou ou un doublon : à vérifier.</div>
        @endif
    @endif

    <p class="barre-actions">
        <a href="/rapports/{{ strtolower($rapport['code']) }}/csv" class="bouton">Télécharger en CSV</a>
        <span class="petit">{{ count($lignes) }} ligne(s)</span>
    </p>

    <div class="table-defilante">
        <table>
            <thead>
                <tr>
                    @foreach ($rapport['colonnes'] as $col)
                        <th class="{{ in_array($col['type'], ['montant', 'entier', 'quantite', 'pourcent']) ? 'droite' : '' }}">{{ $col['libelle'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($lignes as $ligne)
                    <tr>
                        @foreach ($rapport['colonnes'] as $col)
                            <td class="{{ in_array($col['type'], ['montant', 'entier', 'quantite', 'pourcent']) ? 'droite' : '' }}">{{ \App\Support\Rapports::formater($ligne->{$col['champ']}, $col['type']) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($rapport['colonnes']) }}" class="vide">Aucun résultat pour le moment.</td></tr>
                @endforelse
            </tbody>
            @if (count($totaux) > 0 && count($lignes) > 0)
                <tfoot>
                    <tr>
                        @foreach ($rapport['colonnes'] as $i => $col)
                            <td class="{{ in_array($col['type'], ['montant', 'entier', 'quantite', 'pourcent']) ? 'droite' : '' }}">
                                @if (isset($totaux[$col['champ']]))
                                    {{ \App\Support\Rapports::formater($totaux[$col['champ']], $col['type']) }}
                                @elseif ($i === 0)
                                    Total
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    {{-- La requête elle-même : utile pour expliquer le résultat en soutenance --}}
    <details class="carte">
        <summary>Voir la requête SQL</summary>
        <pre style="overflow-x:auto">{{ $rapport['sql'] }}</pre>
    </details>
@endsection
