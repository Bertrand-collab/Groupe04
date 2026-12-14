@extends('layouts.client')
@section('titre', $article->designation)

@section('contenu')
    <p><a href="/catalogue">← Retour au catalogue</a></p>

    <h1>{{ $article->designation }}</h1>
    <p>Famille : {{ $article->famille->libelle }} · Référence {{ $article->reference }}</p>

    @if ($article->description)
        <p>{{ $article->description }}</p>
    @endif

    <p class="prix">@fcfa($article->prix_unitaire_ht) <small>HT par {{ $article->unite->code_unite }}</small></p>
    <p class="prix-ttc">≈ @fcfa(\App\Support\Panier::ttc($article->prix_unitaire_ht, $taux)) TTC</p>

    <form method="POST" action="/panier/ajouter" class="formulaire-en-ligne">
        @csrf
        <input type="hidden" name="id_article" value="{{ $article->id_article }}">
        <input type="number" name="quantite" value="1" min="1" max="9999" class="quantite">
        <button type="submit" class="bouton">Ajouter au panier</button>
    </form>
@endsection
