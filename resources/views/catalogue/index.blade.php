@extends('layouts.client')
@section('titre', 'Catalogue')

@section('contenu')
    <h1>Catalogue</h1>

    <form method="GET" action="/catalogue" class="filtres">
        <input type="search" name="q" value="{{ $filtres['q'] ?? '' }}" placeholder="Rechercher un article…">
        <select name="famille">
            <option value="">Toutes les familles</option>
            @foreach ($familles as $f)
                <option value="{{ $f->id_famille }}" @selected((string) ($filtres['famille'] ?? '') === (string) $f->id_famille)>{{ $f->libelle }}</option>
            @endforeach
        </select>
        <button type="submit" class="bouton">Filtrer</button>
    </form>

    <div class="grille">
        @forelse ($articles as $a)
            <article class="carte">
                <p class="carte-famille">{{ $a->famille->libelle }}</p>
                <h2><a href="/catalogue/{{ $a->id_article }}">{{ $a->designation }}</a></h2>
                <p class="carte-ref">Réf. {{ $a->reference }} · par {{ $a->unite->code_unite }}</p>
                <p class="prix">@fcfa($a->prix_unitaire_ht) <small>HT</small></p>
                <p class="prix-ttc">≈ @fcfa(\App\Support\Panier::ttc($a->prix_unitaire_ht, $taux)) TTC</p>

                <form method="POST" action="/panier/ajouter" class="formulaire-en-ligne">
                    @csrf
                    <input type="hidden" name="id_article" value="{{ $a->id_article }}">
                    <input type="number" name="quantite" value="1" min="1" max="9999" class="quantite">
                    <button type="submit" class="bouton">Ajouter</button>
                </form>
            </article>
        @empty
            <p>Aucun article ne correspond à votre recherche.</p>
        @endforelse
    </div>

    {{ $articles->links() }}
@endsection
