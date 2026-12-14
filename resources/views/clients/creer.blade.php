@extends('layouts.gestion')

@section('titre', 'Nouveau client')

@section('contenu')
<h1>Nouveau client</h1>
<p><a href="/clients">Liste des clients</a></p>

<form method="POST" action="/clients">
    @csrf

    <p>
        <label>Type</label><br>
        <select type="text" name="type_client">
            <option value="PHYSIQUE" @selected(old('type_client') == 'PHYSIQUE')>Personne physique</option>
            <option value="MORALE" @selected(old('type_client') == 'MORALE')>Personne morale</option>
        </select>
    </p>

    <p>
        <label>Nom</label><br>
        <input type="text" name="nom" value="{{ old('nom') }}">
    </p>

    <p>
        <label>NIU (obligatoire pour une personne morale)</label><br>
        <input type="text" name="niu" value="{{ old('niu')}}">
    </p>

    <p>
        <label>Télephone</label><br>
        <input type="text" name="telephone" value="{{ old('telephone') }}">
    </p>

    <p>
        <label>Email</label><br>
        <input type="text" name="email" value="{{ old('email') }}">
    </p>

    <button type="submit">Enregistrer</button>
    <a href="/clients">Annuler</a>

</form>
@endsection
