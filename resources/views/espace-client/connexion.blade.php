@extends('layouts.client')
@section('titre', 'Connexion')

@section('contenu')
    <h1>Connexion</h1>
    @include('partials.erreurs')

    <form method="POST" action="/espace-client/connexion" class="formulaire">
        @csrf
        <label>E-mail
            <input type="email" name="email" value="{{ old('email') }}" required autofocus>
        </label>
        <label>Mot de passe
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="bouton">Se connecter</button>
    </form>

    <p>Pas encore de compte ? <a href="/espace-client/inscription">Créer un compte</a></p>
@endsection
