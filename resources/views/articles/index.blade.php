@extends('layouts.gestion')

@section('titre', 'Articles')

@section('contenu')
<div class="titre-section">
    <div><h1>Catalogue des articles</h1><p class="texte-secondaire">Articles, prestations et services proposés par NST SARL.</p></div>
    @if (auth()->user()->role === 'ADMINISTRATEUR')
        <div class="barre-actions">
            <a href="/familles" class="bouton-secondaire">Gérer les familles</a>
            <a href="/articles/creer" class="bouton">+ Nouvel article</a>
        </div>
    @endif
</div>
<div class="carte">
    <div class="table-defilante"><table class="table-catalogue">
        <thead><tr><th>Photo</th><th>Référence</th><th>Désignation</th><th>Catégorie / Famille</th><th>Prix HT</th><th>Unité</th><th>Actif</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($articles as $article)
            <tr>
                <td>
                    @if($article->photo)
                        <img class="photo-article" src="{{ asset('storage/'.$article->photo) }}" alt="{{ $article->designation }}">
                    @else
                        <div class="photo-article photo-article-vide">—</div>
                    @endif
                </td>
                <td>{{ $article->reference }}</td>
                <td class="designation-article">{{ $article->designation }}</td>
                <td><span class="texte-secondaire">{{ $article->famille->categorie->libelle }}</span><br>{{ $article->famille->libelle }}</td>
                <td class="montant-tableau">{{ number_format($article->prix_unitaire_ht, 0, ',', ' ') }} F</td>
                <td>{{ $article->unite->code_unite }}</td>
                <td><span class="pastille {{ $article->actif ? 'statut-accepte' : 'statut-refuse' }}">{{ $article->actif ? 'Actif' : 'Inactif' }}</span></td>
                <td>@if (auth()->user()->role === 'ADMINISTRATEUR')<a href="/articles/{{ $article->id_article }}/modifier">Modifier</a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="vide">Aucun article enregistré.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
