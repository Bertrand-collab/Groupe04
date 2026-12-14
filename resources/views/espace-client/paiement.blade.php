@extends('layouts.client')
@section('titre', 'Paiement')

@section('contenu')
    <h1>Payer la facture {{ $facture->document->numero }}</h1>
    @include('partials.erreurs')

    <p class="prix">Reste à payer : @fcfa($solde->solde_restant)</p>

    <div class="alerte alerte-info">Paiement simulé (projet pédagogique) : aucun opérateur n'est contacté et aucun argent n'est débité.</div>

    <form method="POST" action="/espace-client/factures/{{ $facture->id_document }}/payer" class="formulaire">
        @csrf
        <label>Opérateur
            <select name="operateur">
                <option value="MTN" @selected(old('operateur') === 'MTN')>MTN Mobile Money</option>
                <option value="ORANGE" @selected(old('operateur') === 'ORANGE')>Orange Money</option>
            </select>
        </label>
        <label>Numéro de téléphone <input type="text" name="telephone" value="{{ old('telephone') }}" placeholder="6XX XX XX XX" required></label>
        <button type="submit" class="bouton">Payer @fcfa($solde->solde_restant)</button>
    </form>

    <p><a href="/espace-client/factures/{{ $facture->id_document }}">Payer plus tard</a></p>
@endsection
