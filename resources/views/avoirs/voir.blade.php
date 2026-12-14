@extends('layouts.gestion')

@section('titre', 'Avoir')

@section('contenu')
@php($document = $avoir->document)
@php($peutGerer = in_array(auth()->user()->role, ['COMPTABLE', 'ADMINISTRATEUR']))
@php($modifiable = $peutGerer && !$document->estEmis())

<h1>Avoir {{ $document->numero ?? '(brouillon n° ' . $document->id_document . ')' }}</h1>
<p><a href="/avoirs" class="lien-retour">← Liste des avoirs</a></p>
<p><a href="/avoirs/{{ $avoir->id_document }}/pdf" target="_blank">Télécharger le PDF</a></p>

<p>
    État : <strong>{{ $document->estEmis() ? 'Émis' : 'Brouillon' }}</strong><br>
    Client : <a href="/clients/{{ $document->client->id_client }}">{{ $document->client->nom }}</a><br>
    Facture corrigée :
    <a href="/factures/{{ $avoir->id_facture_corrigee }}">{{ $avoir->factureCorrigee->document->numero }}</a><br>
    Motif : {{ $avoir->motif }}<br>
    Créé le : {{ $document->date_creation->format('d/m/Y') }}<br>
    @if ($document->date_emission)
        Émis le : {{ \Carbon\Carbon::parse($document->date_emission)->format('d/m/Y') }}<br>
    @endif
    TVA :
    @if ($document->tauxTva)
        {{ $document->tauxTva->taux }} %
    @else
        Exonéré ({{ $document->motif_exoneration }})
    @endif
</p>

@if ($peutGerer && !$document->estEmis())
    <form method="POST" action="/avoirs/{{ $avoir->id_document }}/emettre" class="en-ligne"
          onsubmit="return confirm('Émettre cet avoir ? La facture sera annulée définitivement.')">
        @csrf
        <button type="submit">Émettre l'avoir</button>
    </form>
    <form method="POST" action="/avoirs/{{ $avoir->id_document }}" class="en-ligne"
          onsubmit="return confirm('Supprimer ce brouillon ?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="bouton-danger">Supprimer le brouillon</button>
    </form>
@endif

@include('partials.contenu_document', ['phraseLettres' => 'Arrêté le présent avoir à la somme de'])

@if ($modifiable)
    <h3>Motif</h3>
    <form method="POST" action="/avoirs/{{ $avoir->id_document }}/motif">
        @csrf
        @method('PUT')
        <input type="text" name="motif" size="60" value="{{ old('motif', $avoir->motif) }}">
        <button type="submit">Modifier le motif</button>
    </form>

    <p>Retire ou ajuste les lignes pour ne créditer que ce qui est nécessaire, puis émets l'avoir.</p>

    @include('partials.edition_document')
@endif
@endsection
