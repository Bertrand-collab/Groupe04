@extends('layouts.gestion')

@section('titre', 'Avoirs')

@section('contenu')
<h1>Avoirs</h1>

<p>Pour créer un avoir, ouvre une facture émise.</p>

<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Numéro</th>
            <th>Client</th>
            <th>Facture corrigée</th>
            <th>État</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($avoirs as $a)
            <tr>
                <td>
                    <a href="/avoirs/{{ $a->id_document }}">
                        {{ $a->document->numero ?? 'Brouillon n° ' . $a->id_document }}
                    </a>
                </td>
                <td>{{ $a->document->client->nom }}</td>
                <td>{{ $a->factureCorrigee->document->numero }}</td>
                <td>{{ $a->document->estEmis() ? 'Émis' : 'Brouillon' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="4">Aucun avoir.</td>
            </tr>
        @endforelse
    </tbody>
</table></div>
@endsection
