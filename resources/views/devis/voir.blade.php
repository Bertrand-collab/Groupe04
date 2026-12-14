@extends('layouts.gestion')

@section('titre', 'Devis')

@section('contenu')
@php($document = $devis->document)
@php($modifiable = !$document->estEmis() && in_array(auth()->user()->role, ['COMMERCIAL', 'ADMINISTRATEUR']))

<h1>Devis {{ $document->numero ?? '(brouillon n° ' . $document->id_document . ')' }}</h1>
<p><a href="/devis" class="lien-retour">← Liste des devis</a></p>
<p><a href="/devis/{{ $devis->id_document }}/pdf" target="_blank">Télécharger le PDF</a></p>

@if (in_array(auth()->user()->role, ['COMMERCIAL', 'ADMINISTRATEUR']))
    <form method="POST" action="/devis/{{ $devis->id_document }}/dupliquer" class="en-ligne"
          onsubmit="return confirm('Créer un nouveau brouillon à partir de ce devis ?')">
        @csrf
        <button type="submit">Dupliquer ce devis</button>
    </form>
@endif

<p>
    Statut : @include('partials.pastille', ['code' => $devis->statut_devis])<br>
    Client : <a href="/clients/{{ $document->client->id_client }}">{{ $document->client->nom }}</a><br>
    Créé le : {{ $document->date_creation->format('d/m/Y') }}<br>
    Validité : {{ $devis->duree_validite_jours }} jours<br>
    @if ($document->date_emission)
        Émis le : {{ \Carbon\Carbon::parse($document->date_emission)->format('d/m/Y') }}
        (valable jusqu'au {{ \Carbon\Carbon::parse($document->date_emission)->addDays($devis->duree_validite_jours)->format('d/m/Y') }})<br>
    @endif
    Facturation : {{ $document->adresseFacturation->quartier }}, {{ $document->adresseFacturation->ville }}<br>
    @if ($document->adresseExecution)
        Exécution : {{ $document->adresseExecution->quartier }}, {{ $document->adresseExecution->ville }}<br>
    @endif
    TVA :
    @if ($document->tauxTva)
        {{ $document->tauxTva->taux }} %
    @else
        Exonéré ({{ $document->motif_exoneration }})
    @endif
</p>

@if (in_array(auth()->user()->role, ['COMMERCIAL', 'ADMINISTRATEUR']))
    @if (!$document->estEmis())
        <form method="POST" action="/devis/{{ $devis->id_document }}/emettre"
              onsubmit="return confirm('Émettre ce devis ? Un numéro définitif sera attribué et le devis ne pourra plus être modifié.')">
            @csrf
            <button type="submit">Émettre le devis</button>
        </form>
    @elseif ($devis->statut_devis === 'ENVOYE')
        <form method="POST" action="/devis/{{ $devis->id_document }}/statut" class="en-ligne">
            @csrf
            <input type="hidden" name="statut" value="ACCEPTE">
            <button type="submit">Marquer comme accepté</button>
        </form>
        <form method="POST" action="/devis/{{ $devis->id_document }}/statut" class="en-ligne">
            @csrf
            <input type="hidden" name="statut" value="REFUSE">
            <button type="submit">Marquer comme refusé</button>
        </form>
    @endif
@endif

@if ($devis->statut_devis === 'ACCEPTE')
    @foreach ($factures as $f)
        <p>Facture issue de ce devis :
            <a href="/factures/{{ $f->id_document }}">{{ $f->document->numero ?? 'brouillon n° ' . $f->id_document }}</a>
        </p>
    @endforeach

    @if (in_array(auth()->user()->role, ['COMPTABLE', 'ADMINISTRATEUR']))
        <form method="POST" action="/devis/{{ $devis->id_document }}/facturer"
              onsubmit="return confirm('Créer une nouvelle facture brouillon à partir de ce devis ?')">
            @csrf
            <button type="submit">Convertir en facture (copie modifiable)</button>
        </form>
    @endif
@endif

@include('partials.contenu_document', ['phraseLettres' => 'Arrêté le présent devis à la somme de'])

@if ($modifiable)
    @include('partials.edition_document')
@endif
@endsection
