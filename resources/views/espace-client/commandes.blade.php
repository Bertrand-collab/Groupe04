@extends('layouts.client')
@section('titre', 'Mes commandes')

@section('contenu')
    <h1>Mes commandes</h1>
    <table class="tableau">
        <thead><tr><th>Facture</th><th>Date</th><th>Réception</th><th>Statut</th><th class="droite">Total TTC</th></tr></thead>
        @forelse ($commandes as $c)
            <tr>
                <td><a href="/espace-client/factures/{{ $c->id_document }}">{{ $c->numero }}</a></td>
                <td>{{ \Carbon\Carbon::parse($c->date_commande)->format('d/m/Y') }}</td>
                <td>{{ $c->mode_livraison === 'RETRAIT' ? 'Retrait sur place' : 'Livraison' }}</td>
                <td>@include('partials.statut', ['code' => $c->statut_commande])</td>
                <td class="droite">@fcfa($c->total_ttc)</td>
            </tr>
        @empty
            <tr><td colspan="5">Aucune commande pour le moment.</td></tr>
        @endforelse
    </table>
@endsection
