@extends('layouts.gestion')

@section('titre', 'Factures')

@section('contenu')
<h1>Factures</h1>

<p>Pour créer une facture, convertis un devis accepté depuis sa fiche.</p>

<div class="table-defilante"><table>
    <thead>
        <tr>
            <th>Numéro</th>
            <th>Client</th>
            <th>Créée le</th>
            <th>Statut</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($factures as $f)
            <tr>
                <td>
                    <a href="/factures/{{ $f->id_document }}">
                        {{ $f->document->numero ?? 'Brouillon n° ' . $f->id_document }}
                    </a>
                </td>
                <td>{{ $f->document->client->nom }}</td>
                <td>{{ $f->document->date_creation->format('d/m/Y') }}</td>
                <td>@include('partials.pastille', ['code' => $f->statut_facture])</td>
            </tr>
        @empty
            <tr>
                <td colspan="4">Aucune facture.</td>
            </tr>
        @endforelse
    </tbody>
</table></div>
@endsection
