@extends('layouts.client')
@section('titre', 'Facture ' . $document->numero)

@section('contenu')
    <p><a href="/espace-client/factures">← Mes factures</a></p>
    <h1>Facture {{ $document->numero }}</h1>
    <p>@include('partials.statut', ['code' => $facture->statut_facture])
       · émise le {{ \Carbon\Carbon::parse($document->date_emission)->format('d/m/Y') }}</p>

    @include('partials.detail-document')

    <h2>Paiements</h2>
    <table class="tableau">
        @forelse ($reglements as $r)
            <tr>
                <td>{{ \Carbon\Carbon::parse($r->date_reglement)->format('d/m/Y') }}</td>
                <td>{{ $r->mode_reglement }} {{ $r->reference ? '(' . $r->reference . ')' : '' }}</td>
                <td class="droite">@fcfa($r->montant)</td>
            </tr>
        @empty
            <tr><td colspan="3">Aucun paiement enregistré.</td></tr>
        @endforelse
        <tfoot>
            <tr class="total">
                <td colspan="2" class="droite">{{ $solde->solde_restant < 0 ? 'À vous rembourser' : 'Reste à payer' }}</td>
                <td class="droite">@fcfa(abs($solde->solde_restant))</td>
            </tr>
        </tfoot>
    </table>

    <div class="actions">
        <a href="/espace-client/factures/{{ $facture->id_document }}/pdf" class="bouton bouton-secondaire">Télécharger le PDF</a>
        @if (in_array($facture->statut_facture, ['EMISE', 'PARTIELLEMENT_PAYEE']) && $solde->solde_restant > 0)
            <a href="/espace-client/factures/{{ $facture->id_document }}/payer" class="bouton">Payer</a>
        @endif
    </div>
@endsection
