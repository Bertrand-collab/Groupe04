@extends('layouts.client')
@section('titre', 'Mes factures')

@section('contenu')
    <h1>Mes factures</h1>
    <table class="tableau">
        <thead><tr><th>Numéro</th><th>Date</th><th>Statut</th><th class="droite">Total TTC</th><th class="droite">Reste à payer</th><th></th></tr></thead>
        @forelse ($factures as $f)
            <tr>
                <td>{{ $f->numero }}</td>
                <td>{{ \Carbon\Carbon::parse($f->date_emission)->format('d/m/Y') }}</td>
                <td>@include('partials.statut', ['code' => $f->statut_facture])</td>
                <td class="droite">@fcfa($f->total_ttc)</td>
                <td class="droite">@fcfa(max(0, $f->solde_restant))</td>
                <td><a href="/espace-client/factures/{{ $f->id_document }}">Voir</a></td>
            </tr>
        @empty
            <tr><td colspan="6">Aucune facture pour le moment.</td></tr>
        @endforelse
    </table>
@endsection
