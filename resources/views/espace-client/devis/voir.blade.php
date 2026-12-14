@extends('layouts.client')
@section('titre', 'Devis ' . ($document->numero ?? ''))

@section('contenu')
    <p><a href="/espace-client/devis">← Mes devis</a></p>
    <h1>Devis {{ $document->numero ?? '(demande en cours de traitement)' }}</h1>
    <p>@include('partials.statut', ['code' => $devis->statut_devis])</p>

    @if ($document->estEmis())
        <p>
            Émis le {{ \Carbon\Carbon::parse($document->date_emission)->format('d/m/Y') }} ·
            valable jusqu'au {{ \Carbon\Carbon::parse($document->date_emission)->addDays($devis->duree_validite_jours)->format('d/m/Y') }}
        </p>
    @else
        <p>Nous préparons votre devis. Vous serez prévenu dès qu'il sera prêt.</p>
    @endif

    @if ($document->adresseExecution)
        <p>Lieu d'exécution : {{ $document->adresseExecution->quartier }}, {{ $document->adresseExecution->ville }}</p>
    @endif

    @include('partials.detail-document')

    <div class="actions">
        @if ($document->estEmis())
            <a href="/espace-client/devis/{{ $devis->id_document }}/pdf" class="bouton bouton-secondaire">Télécharger le PDF</a>
        @endif

        @if ($devis->statut_devis === 'ENVOYE')
            <form method="POST" action="/espace-client/devis/{{ $devis->id_document }}/reponse">
                @csrf
                <button type="submit" name="reponse" value="ACCEPTE" class="bouton">Accepter ce devis</button>
                <button type="submit" name="reponse" value="REFUSE" class="bouton bouton-danger">Refuser</button>
            </form>
        @endif
    </div>
@endsection
