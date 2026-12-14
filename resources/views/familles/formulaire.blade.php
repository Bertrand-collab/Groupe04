@extends('layouts.gestion')

@section('titre', $famille->exists ? 'Modifier une famille' : 'Créer une famille')

@section('contenu')
<h1>{{ $famille->exists ? 'Modifier la famille' : 'Nouvelle famille' }}</h1>
<div class="carte formulaire-carte">
    <form method="POST" action="{{ $famille->exists ? '/familles/'.$famille->id_famille : '/familles' }}">
        @csrf
        @if($famille->exists) @method('PUT') @endif

        <div class="grille-formulaire">
            <div class="champ-formulaire">
                <label for="code_famille">Code de la famille</label>
                <input id="code_famille" name="code_famille" maxlength="20" required value="{{ old('code_famille', $famille->code_famille) }}" placeholder="Ex. INFO-ACCESS">
            </div>
            <div class="champ-formulaire">
                <label for="libelle">Nom de la famille</label>
                <input id="libelle" name="libelle" maxlength="80" required value="{{ old('libelle', $famille->libelle) }}" placeholder="Ex. Accessoires informatiques">
            </div>
            <div class="champ-formulaire">
                <label for="id_categorie">Catégorie</label>
                <select id="id_categorie" name="id_categorie" required>
                    <option value="">Choisir une catégorie</option>
                    @foreach($categories as $categorie)
                        <option value="{{ $categorie->id_categorie }}" @selected(old('id_categorie', $famille->id_categorie) == $categorie->id_categorie)>{{ $categorie->libelle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="champ-formulaire">
                <label for="type_famille">Type métier</label>
                <select id="type_famille" name="type_famille" required>
                    @foreach($types as $valeur => $libelle)
                        <option value="{{ $valeur }}" @selected(old('type_famille', $famille->type_famille) == $valeur)>{{ $libelle }}</option>
                    @endforeach
                </select>
                <small>Ce type conserve les règles particulières des lignes de main-d’œuvre.</small>
            </div>
        </div>
        <div class="barre-actions">
            <button type="submit" class="bouton">{{ $famille->exists ? 'Enregistrer les modifications' : 'Créer la famille' }}</button>
            <a href="/familles" class="bouton-secondaire">Annuler</a>
        </div>
    </form>
</div>
@endsection
