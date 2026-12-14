@extends('layouts.auth')
@section('titre', 'Connexion')

@section('contenu')
    <h1>Connexion</h1>

    <form method="POST" action="/connexion">
        @csrf
        <label for="login">Login</label>
        <input type="text" id="login" name="login" value="{{ old('login') }}" autofocus>

        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password">

        <button type="submit">Se connecter</button>
    </form>

    @error('login')
        <div class="alerte alerte-erreur" style="margin-top:1rem">{{ $message }}</div>
    @enderror
@endsection
