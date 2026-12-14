@extends('layouts.client')
@section('titre', 'Créer un compte')

@section('contenu')
    <h1>Créer un compte</h1>
    @include('partials.erreurs')

    <form method="POST" action="/espace-client/inscription" class="formulaire">
        @csrf

        <label>Vous êtes
            {{-- old('champ', 'valeur par défaut') : réaffiche ce qui avait été saisi en cas d'erreur --}}
            <select name="type_client">
                <option value="PHYSIQUE" @selected(old('type_client', 'PHYSIQUE') === 'PHYSIQUE')>Un particulier</option>
                <option value="MORALE" @selected(old('type_client') === 'MORALE')>Une entreprise</option>
            </select>
        </label><br><br>
        <label>Nom (ou raison sociale) <input type="text" name="nom" value="{{ old('nom') }}" required></label><br><br>
        <label>NIU (entreprises seulement) <input type="text" name="niu" value="{{ old('niu') }}"></label><br><br>
        <label>Téléphone <input type="text" name="telephone" value="{{ old('telephone') }}" placeholder="+237 6XX XX XX XX"></label><br><br>
        <label>E-mail <input type="email" name="email" value="{{ old('email') }}" required></label><br><br>
        <label>Mot de passe (8 caractères minimum) <input type="password" name="mot_de_passe" required></label><br><br>
        <label>Confirmer le mot de passe <input type="password" name="mot_de_passe_confirmation" required></label><br><br>

        <h2>Adresse de facturation</h2>
        <label>Quartier <input type="text" name="quartier" value="{{ old('quartier') }}" required></label><br><br>
        <label>Ville <input type="text" name="ville" value="{{ old('ville') }}" required></label><br><br>
        <label>Complément <input type="text" name="complement" value="{{ old('complement') }}"></label><br><br>

        <label class="case">
            <input type="checkbox" name="consentement" value="1" required>
            J'accepte que mes données personnelles soient enregistrées pour gérer mon compte et mes commandes
            (loi n° 2024/017). Je peux demander leur suppression à tout moment.
        </label><br>

        <button type="submit" class="bouton">Créer mon compte</button>
    </form>

    <p>Déjà inscrit ? <a href="/espace-client/connexion">Se connecter</a></p>
@endsection
