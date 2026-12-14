@extends('layouts.client')
@section('titre', 'Mon profil')

@section('contenu')
    <h1>Mon profil</h1>
    @include('partials.erreurs')

    <form method="POST" action="/espace-client/profil" class="formulaire">
        @csrf @method('PUT')
        <label>E-mail (non modifiable) <input type="email" value="{{ $compte->email }}" disabled></label>
        <label>Nom <input type="text" name="nom" value="{{ old('nom', $client->nom) }}" required></label>
        <label>Téléphone <input type="text" name="telephone" value="{{ old('telephone', $client->telephone) }}"></label>
        <button type="submit" class="bouton">Enregistrer</button>
    </form>

    <h2>Changer de mot de passe</h2>
    <form method="POST" action="/espace-client/profil/mot-de-passe" class="formulaire">
        @csrf @method('PUT')
        <label>Mot de passe actuel <input type="password" name="mot_de_passe_actuel" required></label>
        <label>Nouveau mot de passe <input type="password" name="mot_de_passe" required></label>
        <label>Confirmer <input type="password" name="mot_de_passe_confirmation" required></label>
        <button type="submit" class="bouton">Changer</button>
    </form>
@endsection
