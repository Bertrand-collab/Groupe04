@extends('layouts.client')
@section('titre', 'Mes devis')

@section('contenu')
    <h1>Mes devis</h1>
    <table class="tableau">
        <thead><tr><th>Numéro</th><th>Date</th><th>Statut</th><th class="droite">Total TTC</th><th></th></tr></thead>
        @forelse ($devis as $d)
            <tr>
                <td>{{ $d->numero ?? 'Demande en cours' }}</td>
                <td>{{ \Carbon\Carbon::parse($d->date_emission ?? $d->date_creation)->format('d/m/Y') }}</td>
                <td>@include('partials.statut', ['code' => $d->statut_devis])</td>
                <td class="droite">@fcfa($d->total_ttc)</td>
                <td><a href="/espace-client/devis/{{ $d->id_document }}">Voir</a></td>
            </tr>
        @empty
            <tr><td colspan="5">Aucun devis pour le moment. <a href="/catalogue">Parcourir le catalogue</a></td></tr>
        @endforelse
    </table>
@endsection
