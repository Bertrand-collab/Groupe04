@extends('layouts.gestion')

@section('titre', 'Devis')

@section('contenu')
<h1>Devis</h1>

<p>Pour créer un devis, ouvre la fiche d'un client.</p>

<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Numéro</th>
            <th>Client</th>
            <th>Créé le</th>
            <th>Statut</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($devis as $d)
            <tr>
                <td>
                    <a href="/devis/{{ $d->id_document }}">
                        {{ $d->document->numero ?? 'Brouillon n° ' . $d->id_document }}
                    </a>
                </td>
                <td>{{ $d->document->client->nom }}</td>
                <td>{{ $d->document->date_creation->format('d/m/Y') }}</td>
                <td>@include('partials.pastille', ['code' => $d->statut_devis])</td>
            </tr>
        @empty
            <tr>
                <td colspan="4">Aucun devis.</td>
            </tr>
        @endforelse
    </tbody>
</table></div>
@endsection
